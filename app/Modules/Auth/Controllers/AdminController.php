<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Models\FeatureFlag;
use App\Modules\Users\Models\User;
use App\Modules\Vendors\Models\Vendor;
use App\Shared\Helpers\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function overview(): JsonResponse
    {
        $usersCount = User::count();
        $vendorsCount = Vendor::count();
        $activeOrders = \App\Modules\Orders\Models\Order::whereNotIn('status', ['delivered', 'cancelled'])->count();
        
        return ApiResponse::success([
            'total_users' => $usersCount,
            'total_vendors' => $vendorsCount,
            'active_orders' => $activeOrders,
        ], 'Admin overview statistics retrieved.');
    }

    public function users(): JsonResponse
    {
        $users = User::paginate(20);
        return response()->json([
            'success' => true,
            'data' => $users->items(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ]
        ]);
    }

    public function approveVendor(string $id): JsonResponse
    {
        $vendor = Vendor::findOrFail($id);
        $vendor->update(['status' => 'active']);
        
        return ApiResponse::success($vendor, 'Vendor approved successfully.');
    }

    public function rejectVendor(Request $request, string $id): JsonResponse
    {
        $request->validate(['reason' => 'required|string']);

        $vendor = Vendor::findOrFail($id);
        $vendor->update([
            'status' => 'suspended',
            'rejection_reason' => $request->reason,
        ]);

        return ApiResponse::success($vendor, 'Vendor rejected successfully.');
    }

    public function toggleFeatureFlag(Request $request, string $key): JsonResponse
    {
        $request->validate(['is_enabled' => 'required|boolean']);

        $flag = FeatureFlag::updateOrCreate(
            ['key' => $key],
            [
                'is_enabled' => $request->is_enabled,
                'updated_by' => $request->user()->id,
            ]
        );

        return ApiResponse::success($flag, "Feature flag {$key} updated successfully.");
    }
}
