<?php

namespace App\Modules\Payments\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\PromoCode;
use App\Modules\Payments\Models\SplitPayment;
use App\Modules\Payments\Services\PaymentService;
use App\Shared\Helpers\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Carbon;

class PaymentController extends Controller
{
    protected PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    public function stkPush(Request $request): JsonResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'reference_id' => 'required|uuid', // Order ID or topup reference
            'type' => 'required|in:stk_push,wallet_topup',
        ]);

        try {
            $result = $this->paymentService->initiateStkPush(
                $request->user(),
                $request->amount,
                $request->reference_id,
                $request->type === 'wallet_topup' ? 'stk_push' : 'stk_push' // Normalize type mapping
            );
            return ApiResponse::success($result, 'M-Pesa STK push initiated successfully.');
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage(), [], 400);
        }
    }

    public function callback(Request $request): JsonResponse
    {
        // IP whitelisting callback middleware is configured at the route/kernel level.
        // For testing/sandbox development we parse the callback raw payload directly.
        try {
            $this->paymentService->handleCallback($request->all());
            return response()->json([
                'ResultCode' => 0,
                'ResultDesc' => 'Success',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'ResultCode' => 1,
                'ResultDesc' => $e->getMessage(),
            ], 400);
        }
    }

    public function b2cCallback(Request $request): JsonResponse
    {
        return response()->json([
            'ResultCode' => 0,
            'ResultDesc' => 'Success',
        ]);
    }

    public function payWithWallet(Request $request): JsonResponse
    {
        $request->validate([
            'order_id' => 'required|uuid',
        ]);

        $order = Order::findOrFail($request->order_id);

        if ($order->customer_id !== $request->user()->id) {
            return ApiResponse::error('Unauthorized.', [], 403);
        }

        try {
            $this->paymentService->payFromWallet($request->user(), $order);
            return ApiResponse::success(null, 'Payment successful from wallet.');
        } catch (ValidationException $e) {
            return ApiResponse::error($e->getMessage(), $e->errors(), 422, 'VALIDATION_ERROR');
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage(), [], 400);
        }
    }

    public function initiateSplit(Request $request): JsonResponse
    {
        $request->validate([
            'order_id' => 'required|uuid',
            'participants' => 'required|array|min:1',
            'participants.*' => 'required|uuid|exists:users,id',
        ]);

        $order = Order::findOrFail($request->order_id);

        if ($order->customer_id !== $request->user()->id) {
            return ApiResponse::error('Unauthorized.', [], 403);
        }

        try {
            $this->paymentService->initiateSplit($order, $request->participants);
            return ApiResponse::success(null, 'Split payment initiated successfully.', 201);
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage(), [], 400);
        }
    }

    public function paySplitShare(Request $request, string $id): JsonResponse
    {
        try {
            $this->paymentService->paySplitShare($request->user(), $id);
            return ApiResponse::success(null, 'Split share paid successfully.');
        } catch (ValidationException $e) {
            return ApiResponse::error($e->getMessage(), $e->errors(), 422, 'VALIDATION_ERROR');
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage(), [], 400);
        }
    }

    public function validatePromo(Request $request): JsonResponse
    {
        $request->validate([
            'code' => 'required|string',
            'subtotal' => 'required|numeric',
        ]);

        $promo = PromoCode::where('code', $request->code)
            ->where('is_active', true)
            ->where('valid_from', '<=', Carbon::now())
            ->where('valid_until', '>=', Carbon::now())
            ->first();

        if (!$promo) {
            return ApiResponse::error('Invalid or expired promo code.', [], 404);
        }

        if ($request->subtotal < $promo->min_order_amount) {
            return ApiResponse::error("Minimum order amount of KES {$promo->min_order_amount} not met.", [], 422);
        }

        if ($promo->usage_limit !== null && $promo->used_count >= $promo->usage_limit) {
            return ApiResponse::error('Promo code usage limit reached.', [], 422);
        }

        return ApiResponse::success([
            'code' => $promo->code,
            'type' => $promo->type,
            'value' => $promo->value,
            'max_discount' => $promo->max_discount,
        ], 'Promo code is valid.');
    }
}
