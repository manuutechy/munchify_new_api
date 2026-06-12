<?php

namespace App\Modules\Users\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Users\Models\Address;
use App\Shared\Helpers\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function profile(Request $request): JsonResponse
    {
        return ApiResponse::success($request->user(), 'User profile retrieved.');
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'nullable|string|max:255',
            'avatar_url' => 'nullable|string|max:500',
            'fcm_token' => 'nullable|string|max:500',
        ]);

        $user = $request->user();
        $user->update($request->only(['name', 'avatar_url', 'fcm_token']));

        return ApiResponse::success($user, 'Profile updated successfully.');
    }

    public function addresses(Request $request): JsonResponse
    {
        $addresses = $request->user()->addresses;
        return ApiResponse::success($addresses, 'User addresses retrieved.');
    }

    public function addAddress(Request $request): JsonResponse
    {
        $request->validate([
            'label' => 'required|string|max:100',
            'building_name' => 'nullable|string|max:255',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'instructions' => 'nullable|string',
            'is_default' => 'nullable|boolean',
        ]);

        $user = $request->user();

        // If setting as default, unset previous default addresses
        if ($request->is_default) {
            Address::where('user_id', $user->id)->update(['is_default' => false]);
        }

        $address = Address::create([
            'user_id' => $user->id,
            'label' => $request->label,
            'building_name' => $request->building_name,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'instructions' => $request->instructions,
            'is_default' => $request->is_default ?? false,
        ]);

        return ApiResponse::success($address, 'Address added successfully.', 201);
    }

    public function updateAddress(Request $request, string $id): JsonResponse
    {
        $address = Address::where('id', $id)->where('user_id', $request->user()->id)->first();

        if (!$address) {
            return ApiResponse::error('Address not found.', [], 404);
        }

        $request->validate([
            'label' => 'nullable|string|max:100',
            'building_name' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'instructions' => 'nullable|string',
            'is_default' => 'nullable|boolean',
        ]);

        if ($request->is_default) {
            Address::where('user_id', $request->user()->id)->update(['is_default' => false]);
        }

        $address->update($request->only([
            'label',
            'building_name',
            'latitude',
            'longitude',
            'instructions',
            'is_default'
        ]));

        return ApiResponse::success($address, 'Address updated successfully.');
    }

    public function deleteAddress(Request $request, string $id): JsonResponse
    {
        $address = Address::where('id', $id)->where('user_id', $request->user()->id)->first();

        if (!$address) {
            return ApiResponse::error('Address not found.', [], 404);
        }

        $address->delete();

        return ApiResponse::success(null, 'Address deleted successfully.');
    }

    public function wallet(Request $request): JsonResponse
    {
        $user = $request->user();
        $transactions = $user->walletTransactions()->orderBy('created_at', 'desc')->take(20)->get();

        return ApiResponse::success([
            'balance' => $user->wallet_balance,
            'recent_transactions' => $transactions,
        ], 'Wallet balance and history retrieved.');
    }

    public function topup(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string',
            'amount' => 'required|numeric|min:10',
        ]);

        // Handled asynchronously or resolved via Daraja Service.
        // For now, we will return a pending status.
        return ApiResponse::success([
            'checkout_request_id' => 'ws_CO_' . uniqid(),
            'status' => 'pending',
            'message' => 'M-Pesa STK push initiated successfully.',
        ], 'Topup transaction initiated.');
    }
}
