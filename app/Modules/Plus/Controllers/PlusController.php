<?php

namespace App\Modules\Plus\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Plus\Models\PlusPlan;
use App\Modules\Plus\Models\PlusSubscription;
use App\Shared\Helpers\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PlusController extends Controller
{
    public function plans(): JsonResponse
    {
        $plans = PlusPlan::where('is_active', true)->get();
        return ApiResponse::success($plans, 'Plus plans retrieved.');
    }

    public function subscribe(Request $request): JsonResponse
    {
        $request->validate(['plan_id' => 'required|uuid|exists:plus_plans,id']);

        $user = $request->user();
        $plan = PlusPlan::findOrFail($request->plan_id);

        $subscription = PlusSubscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'current_period_start' => Carbon::now(),
            'current_period_end' => Carbon::now()->addDays($plan->billing_days),
        ]);

        return ApiResponse::success($subscription, 'Subscribed to Plus plan successfully.', 201);
    }

    public function subscription(Request $request): JsonResponse
    {
        $subscription = PlusSubscription::where('user_id', $request->user()->id)
            ->whereIn('status', ['active', 'trialing', 'paused'])
            ->with('plan')
            ->first();

        if (!$subscription) {
            return ApiResponse::error('No active subscription found.', [], 404);
        }

        return ApiResponse::success($subscription, 'Plus subscription retrieved.');
    }

    public function pause(Request $request): JsonResponse
    {
        $subscription = PlusSubscription::where('user_id', $request->user()->id)
            ->where('status', 'active')
            ->first();

        if (!$subscription) {
            return ApiResponse::error('No active subscription to pause.', [], 400);
        }

        $subscription->update([
            'status' => 'paused',
            'paused_at' => Carbon::now(),
        ]);

        return ApiResponse::success($subscription, 'Subscription paused successfully.');
    }

    public function cancel(Request $request): JsonResponse
    {
        $subscription = PlusSubscription::where('user_id', $request->user()->id)
            ->whereIn('status', ['active', 'paused'])
            ->first();

        if (!$subscription) {
            return ApiResponse::error('No subscription to cancel.', [], 400);
        }

        $subscription->update([
            'status' => 'cancelled',
            'cancelled_at' => Carbon::now(),
            'auto_renew' => false,
        ]);

        return ApiResponse::success($subscription, 'Subscription cancelled successfully.');
    }
}
