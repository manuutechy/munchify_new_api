<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Services\AuthService;
use App\Shared\Helpers\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    protected AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function registerPhone(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string',
        ]);

        try {
            $result = $this->authService->sendOtp($request->phone, 'phone');
            return ApiResponse::success($result, 'OTP code sent successfully.');
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage(), [], 400);
        }
    }

    public function verifyRegisterOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string',
            'otp_code' => 'required|string|size:6',
        ]);

        try {
            $this->authService->verifyOtp($request->phone, $request->otp_code, 'phone');
            return ApiResponse::success(null, 'OTP verified successfully.');
        } catch (ValidationException $e) {
            return ApiResponse::error($e->getMessage(), $e->errors(), 422, 'VALIDATION_ERROR');
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage(), [], 400);
        }
    }

    public function completeRegister(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string',
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:users,email',
            'password' => 'nullable|string|min:6',
        ]);

        try {
            $result = $this->authService->completeRegistration(
                $request->phone,
                $request->name,
                $request->email,
                $request->password
            );
            return ApiResponse::success($result, 'Registration completed successfully.');
        } catch (ValidationException $e) {
            return ApiResponse::error($e->getMessage(), $e->errors(), 422, 'VALIDATION_ERROR');
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage(), [], 400);
        }
    }

    public function loginPhone(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string',
        ]);

        try {
            $result = $this->authService->sendOtp($request->phone, 'phone');
            return ApiResponse::success($result, 'OTP sent for login.');
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage(), [], 400);
        }
    }

    public function verifyLoginOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string',
            'otp_code' => 'required|string|size:6',
        ]);

        try {
            $result = $this->authService->verifyLoginOtpAndGetToken($request->phone, $request->otp_code);
            return ApiResponse::success($result, 'Logged in successfully.');
        } catch (ValidationException $e) {
            return ApiResponse::error($e->getMessage(), $e->errors(), 422, 'VALIDATION_ERROR');
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage(), [], 400);
        }
    }

    public function loginEmail(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        try {
            $result = $this->authService->loginEmail($request->email, $request->password);
            return ApiResponse::success($result, 'Logged in successfully.');
        } catch (ValidationException $e) {
            return ApiResponse::error($e->getMessage(), $e->errors(), 422, 'VALIDATION_ERROR');
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage(), [], 400);
        }
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return ApiResponse::success(null, 'Logged out successfully.');
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success($request->user(), 'Profile retrieved successfully.');
    }
}
