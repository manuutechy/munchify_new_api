<?php

namespace App\Modules\Orders\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\GroupOrder;
use App\Modules\Orders\Services\OrderService;
use App\Shared\Helpers\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    protected OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    public function place(Request $request): JsonResponse
    {
        $request->validate([
            'vendor_id' => 'required|uuid',
            'address_id' => 'required|uuid',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|uuid',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.options' => 'nullable|array',
            'items.*.special_note' => 'nullable|string',
            'payment_method' => 'required|in:mpesa,wallet,split',
            'type' => 'nullable|in:instant,scheduled',
            'scheduled_at' => 'nullable|date|after:now',
            'promo_code' => 'nullable|string',
            'special_instructions' => 'nullable|string',
            'group_order_id' => 'nullable|uuid',
        ]);

        try {
            $order = $this->orderService->placeOrder($request->user(), $request->all());
            return ApiResponse::success($order, 'Order placed successfully.', 201);
        } catch (ValidationException $e) {
            return ApiResponse::error($e->getMessage(), $e->errors(), 422, 'VALIDATION_ERROR');
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage(), [], 400);
        }
    }

    public function history(Request $request): JsonResponse
    {
        $orders = Order::where('customer_id', $request->user()->id)
            ->with(['vendor', 'items'])
            ->orderBy('created_at', 'desc')
            ->paginate($request->query('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $orders->items(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ]
        ]);
    }

    public function detail(Request $request, string $id): JsonResponse
    {
        $order = Order::where('id', $id)
            ->where(function ($query) use ($request) {
                $query->where('customer_id', $request->user()->id)
                    ->orWhere('rider_id', $request->user()->id);
            })
            ->with(['vendor', 'items.product', 'statusHistory', 'delivery'])
            ->first();

        if (!$order) {
            return ApiResponse::error('Order not found.', [], 404);
        }

        return ApiResponse::success($order, 'Order detail retrieved.');
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $order = Order::where('id', $id)
            ->where('customer_id', $request->user()->id)
            ->first();

        if (!$order) {
            return ApiResponse::error('Order not found.', [], 404);
        }

        try {
            $this->orderService->cancelOrder($order, $request->reason);
            return ApiResponse::success(null, 'Order cancelled successfully.');
        } catch (ValidationException $e) {
            return ApiResponse::error($e->getMessage(), $e->errors(), 422, 'VALIDATION_ERROR');
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage(), [], 400);
        }
    }

    public function reorder(Request $request, string $id): JsonResponse
    {
        $original = Order::where('id', $id)
            ->where('customer_id', $request->user()->id)
            ->first();

        if (!$original) {
            return ApiResponse::error('Original order not found.', [], 404);
        }

        try {
            $order = $this->orderService->reorder($original, $request->user());
            return ApiResponse::success($order, 'Reorder placed successfully.', 201);
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage(), [], 400);
        }
    }

    public function tracking(Request $request, string $id): JsonResponse
    {
        $order = Order::where('id', $id)
            ->where('customer_id', $request->user()->id)
            ->with('delivery')
            ->first();

        if (!$order) {
            return ApiResponse::error('Order not found.', [], 404);
        }

        $delivery = $order->delivery;

        return ApiResponse::success([
            'order_id' => $order->id,
            'status' => $order->status,
            'rider_location' => $delivery ? [
                'latitude' => $delivery->pickup_lat,
                'longitude' => $delivery->pickup_lng,
            ] : null,
            'estimated_minutes' => $delivery ? $delivery->estimated_minutes : null,
        ], 'Real-time tracking retrieved.');
    }

    public function review(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'vendor_rating' => 'required|integer|between:1,5',
            'rider_rating' => 'nullable|integer|between:1,5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $order = Order::where('id', $id)
            ->where('customer_id', $request->user()->id)
            ->first();

        if (!$order) {
            return ApiResponse::error('Order not found.', [], 404);
        }

        if ($order->status !== 'delivered') {
            return ApiResponse::error('Only delivered orders can be reviewed.', [], 400);
        }

        $review = \App\Modules\Orders\Models\Review::create([
            'order_id' => $order->id,
            'reviewer_id' => $request->user()->id,
            'vendor_id' => $order->vendor_id,
            'rider_id' => $order->rider_id,
            'vendor_rating' => $request->vendor_rating,
            'rider_rating' => $request->rider_rating,
            'comment' => $request->comment,
        ]);

        return ApiResponse::success($review, 'Review submitted successfully.', 201);
    }

    public function createGroup(Request $request): JsonResponse
    {
        $request->validate([
            'vendor_id' => 'required|uuid',
        ]);

        $groupOrder = $this->orderService->createGroupOrder($request->user(), $request->vendor_id);

        return ApiResponse::success($groupOrder, 'Group order initialized successfully.', 201);
    }

    public function joinGroup(Request $request, string $id): JsonResponse
    {
        $groupOrder = GroupOrder::findOrFail($id);

        try {
            $participant = $this->orderService->joinGroupOrder($groupOrder, $request->user());
            return ApiResponse::success($participant, 'Joined group order successfully.', 201);
        } catch (ValidationException $e) {
            return ApiResponse::error($e->getMessage(), $e->errors(), 422, 'VALIDATION_ERROR');
        }
    }

    public function groupState(string $id): JsonResponse
    {
        $groupOrder = GroupOrder::where('id', $id)
            ->with(['initiator', 'vendor', 'participants.user', 'orders.items'])
            ->firstOrFail();

        return ApiResponse::success($groupOrder, 'Group order state retrieved.');
    }
}
