<?php

namespace App\Modules\Orders\Services;

use App\Modules\Catalogue\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\OrderStatusHistory;
use App\Modules\Orders\Models\GroupOrder;
use App\Modules\Orders\Models\GroupOrderParticipant;
use App\Modules\Payments\Models\PromoCode;
use App\Modules\Payments\Models\PromoCodeUsage;
use App\Modules\Users\Models\User;
use App\Modules\Users\Models\Address;
use App\Modules\Vendors\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function placeOrder(User $customer, array $data): Order
    {
        return DB::transaction(function () use ($customer, $data) {
            $vendor = Vendor::findOrFail($data['vendor_id']);
            $address = Address::findOrFail($data['address_id']);

            // 1. Calculate items subtotal
            $subtotal = 0.00;
            $itemsData = [];

            foreach ($data['items'] as $item) {
                $product = Product::where('id', $item['product_id'])
                    ->where('vendor_id', $vendor->id)
                    ->firstOrFail();

                $itemSubtotal = $product->price * $item['quantity'];
                $subtotal += $itemSubtotal;

                $itemsData[] = [
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $item['quantity'],
                    'options' => $item['options'] ?? null,
                    'special_note' => $item['special_note'] ?? null,
                    'subtotal' => $itemSubtotal,
                ];
            }

            // 2. Calculate delivery fee
            $deliveryFee = $this->calculateDeliveryFee($address, $vendor);

            // 3. Apply promo code if present
            $discountAmount = 0.00;
            $promoCode = null;

            if (!empty($data['promo_code'])) {
                $promoCode = PromoCode::where('code', $data['promo_code'])
                    ->where('is_active', true)
                    ->where('valid_from', '<=', Carbon::now())
                    ->where('valid_until', '>=', Carbon::now())
                    ->first();

                if ($promoCode) {
                    if ($subtotal >= $promoCode->min_order_amount) {
                        if ($promoCode->type === 'percentage') {
                            $discountAmount = ($subtotal * $promoCode->value) / 100;
                            if ($promoCode->max_discount) {
                                $discountAmount = min($discountAmount, $promoCode->max_discount);
                            }
                        } elseif ($promoCode->type === 'flat') {
                            $discountAmount = $promoCode->value;
                        } elseif ($promoCode->type === 'free_delivery') {
                            $discountAmount = $deliveryFee;
                        }
                        $discountAmount = min($discountAmount, $subtotal + $deliveryFee);
                    }
                }
            }

            $totalAmount = ($subtotal + $deliveryFee) - $discountAmount;

            // Generate order number: MUN-YYYYMMDD-5RAND
            $orderNumber = 'MUN-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));

            // Create Order
            $order = Order::create([
                'order_number' => $orderNumber,
                'customer_id' => $customer->id,
                'vendor_id' => $vendor->id,
                'address_id' => $address->id,
                'group_order_id' => $data['group_order_id'] ?? null,
                'status' => 'pending',
                'type' => $data['type'] ?? 'instant',
                'scheduled_at' => isset($data['scheduled_at']) ? Carbon::parse($data['scheduled_at']) : null,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'promo_code' => $promoCode ? $promoCode->code : null,
                'payment_method' => $data['payment_method'] ?? 'mpesa',
                'payment_status' => 'pending',
                'special_instructions' => $data['special_instructions'] ?? null,
                'estimated_delivery' => Carbon::now()->addMinutes($vendor->prep_time_minutes + 15),
            ]);

            // Create Order Items
            foreach ($itemsData as $item) {
                $item['order_id'] = $order->id;
                OrderItem::create($item);
            }

            // Create status history log
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => 'pending',
                'note' => 'Order placed and awaiting payment confirmation.',
                'changed_by' => $customer->id,
            ]);

            // Save promo code usage if applied
            if ($promoCode) {
                $promoCode->increment('used_count');
                PromoCodeUsage::create([
                    'promo_id' => $promoCode->id,
                    'user_id' => $customer->id,
                    'order_id' => $order->id,
                    'discount' => $discountAmount,
                ]);
            }

            // If this is part of a group order
            if (!empty($data['group_order_id'])) {
                GroupOrderParticipant::where('group_order_id', $data['group_order_id'])
                    ->where('user_id', $customer->id)
                    ->update(['order_id' => $order->id]);
            }

            return $order;
        });
    }

    public function cancelOrder(Order $order, string $reason): void
    {
        DB::transaction(function () use ($order, $reason) {
            if (in_array($order->status, ['ready', 'picked_up', 'arriving', 'delivered'])) {
                throw ValidationException::withMessages([
                    'status' => ['Orders that are ready, picked up, or already delivered cannot be cancelled.'],
                ]);
            }

            $order->update([
                'status' => 'cancelled',
                'cancelled_at' => Carbon::now(),
                'cancel_reason' => $reason,
            ]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => 'cancelled',
                'note' => "Order cancelled: {$reason}",
            ]);
        });
    }

    public function updateStatus(Order $order, string $status, ?string $note = null, ?string $userId = null): void
    {
        $order->update(['status' => $status]);

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'status' => $status,
            'note' => $note ?? "Order status changed to {$status}.",
            'changed_by' => $userId,
        ]);
    }

    public function calculateDeliveryFee(Address $address, Vendor $vendor): float
    {
        // Compute fee based on coordinates distance
        // Simplified Haversine or simple Euclidean distance calculation
        $lat1 = $address->latitude;
        $lon1 = $address->longitude;
        $lat2 = $vendor->latitude;
        $lon2 = $vendor->longitude;

        $theta = $lon1 - $lon2;
        $dist = sin(deg2rad($lat1)) * sin(deg2rad($lat2)) +  cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($theta));
        $dist = acos($dist);
        $dist = rad2deg($dist);
        $miles = $dist * 60 * 1.1515;
        $km = $miles * 1.609344;

        // Base fee: 50 KES, +15 KES per km
        $fee = 50.00 + ($km * 15.00);

        return round(min(max($fee, 50.00), 200.00), 2);
    }

    public function reorder(Order $original, User $customer): Order
    {
        $items = $original->items->map(fn($item) => [
            'product_id' => $item->product_id,
            'quantity' => $item->quantity,
            'options' => $item->options,
            'special_note' => $item->special_note,
        ])->toArray();

        return $this->placeOrder($customer, [
            'vendor_id' => $original->vendor_id,
            'address_id' => $original->address_id,
            'items' => $items,
            'payment_method' => $original->payment_method,
            'type' => 'instant',
        ]);
    }

    public function createGroupOrder(User $user, string $vendorId): GroupOrder
    {
        return GroupOrder::create([
            'initiated_by' => $user->id,
            'vendor_id' => $vendorId,
            'status' => 'open',
            'expires_at' => Carbon::now()->addMinutes(60), // Expires in 1 hour
        ]);
    }

    public function joinGroupOrder(GroupOrder $groupOrder, User $user): GroupOrderParticipant
    {
        if ($groupOrder->status !== 'open') {
            throw ValidationException::withMessages([
                'status' => ['This group order is no longer open for joining.'],
            ]);
        }

        return GroupOrderParticipant::firstOrCreate([
            'group_order_id' => $groupOrder->id,
            'user_id' => $user->id,
        ]);
    }
}
