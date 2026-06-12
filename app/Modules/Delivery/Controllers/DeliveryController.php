<?php

namespace App\Modules\Delivery\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Delivery\Models\Delivery;
use App\Modules\Riders\Models\RiderProfile;
use App\Shared\Helpers\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DeliveryController extends Controller
{
    public function toggleOnline(Request $request): JsonResponse
    {
        $request->validate(['is_online' => 'required|boolean']);

        $rider = RiderProfile::where('user_id', $request->user()->id)->first();
        if (!$rider) {
            return ApiResponse::error('Rider profile not found.', [], 404);
        }

        $rider->update(['is_online' => $request->is_online]);
        return ApiResponse::success($rider, 'Online status updated successfully.');
    }

    public function updateLocation(Request $request): JsonResponse
    {
        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $rider = RiderProfile::where('user_id', $request->user()->id)->first();
        if (!$rider) {
            return ApiResponse::error('Rider profile not found.', [], 404);
        }

        $rider->update([
            'current_lat' => $request->latitude,
            'current_lng' => $request->longitude,
            'last_location_at' => Carbon::now(),
        ]);

        return ApiResponse::success(null, 'Location updated successfully.');
    }

    public function setZone(Request $request): JsonResponse
    {
        $request->validate(['zone_id' => 'required|uuid|exists:zones,id']);

        $rider = RiderProfile::where('user_id', $request->user()->id)->first();
        if (!$rider) {
            return ApiResponse::error('Rider profile not found.', [], 404);
        }

        $rider->update(['zone_id' => $request->zone_id]);
        return ApiResponse::success($rider, 'Active delivery zone updated.');
    }

    public function deliveries(Request $request): JsonResponse
    {
        $deliveries = Delivery::where('rider_id', $request->user()->id)
            ->with('order.vendor')
            ->orderBy('created_at', 'desc')
            ->get();

        return ApiResponse::success($deliveries, 'Deliveries retrieved.');
    }

    public function acceptDelivery(Request $request, string $id): JsonResponse
    {
        $delivery = Delivery::where('id', $id)->first();

        if (!$delivery) {
            return ApiResponse::error('Delivery dispatch not found.', [], 404);
        }

        $delivery->update([
            'status' => 'assigned',
            'rider_id' => $request->user()->id,
            'assigned_at' => Carbon::now(),
        ]);

        // Update corresponding order status
        $delivery->order->update(['status' => 'confirmed']);

        return ApiResponse::success($delivery, 'Delivery dispatch accepted.');
    }

    public function confirmPickup(Request $request, string $id): JsonResponse
    {
        $delivery = Delivery::where('id', $id)->where('rider_id', $request->user()->id)->first();

        if (!$delivery) {
            return ApiResponse::error('Delivery not assigned to you.', [], 404);
        }

        $delivery->update([
            'status' => 'heading_to_customer',
            'picked_up_at' => Carbon::now(),
        ]);

        $delivery->order->update(['status' => 'picked_up']);

        return ApiResponse::success($delivery, 'Order pickup confirmed.');
    }

    public function confirmDelivery(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'proof_photo_url' => 'nullable|string|max:500',
        ]);

        $delivery = Delivery::where('id', $id)->where('rider_id', $request->user()->id)->first();

        if (!$delivery) {
            return ApiResponse::error('Delivery not assigned to you.', [], 404);
        }

        $delivery->update([
            'status' => 'delivered',
            'delivered_at' => Carbon::now(),
            'proof_photo_url' => $request->proof_photo_url,
        ]);

        $delivery->order->update([
            'status' => 'delivered',
            'delivered_at' => Carbon::now(),
            'payment_status' => 'paid', // Mark as paid upon delivery if cash/wallet
        ]);

        // Credit rider earnings to total
        $rider = RiderProfile::where('user_id', $request->user()->id)->first();
        if ($rider) {
            $rider->increment('earnings_today', $delivery->rider_earnings);
            $rider->increment('earnings_total', $delivery->rider_earnings);
            $rider->increment('total_deliveries');
        }

        return ApiResponse::success($delivery, 'Delivery completed successfully.');
    }
}
