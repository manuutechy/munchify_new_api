<?php

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Models\OtpVerification;
use App\Modules\Users\Models\User;
use App\Modules\Notifications\Services\HostPinnacleSmsService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class AuthService
{
    protected HostPinnacleSmsService $smsService;

    public function __construct(HostPinnacleSmsService $smsService)
    {
        $this->smsService = $smsService;
    }

    public function sendOtp(string $phone, string $type = 'phone'): array
    {
        // OTP code generation
        $otpCode = app()->environment('testing') ? '123456' : sprintf('%06d', mt_rand(100000, 999999));
        $expiresAt = Carbon::now()->addMinutes(10);

        $verification = OtpVerification::create([
            'phone' => $phone,
            'otp_code' => $otpCode,
            'type' => $type,
            'expires_at' => $expiresAt,
            'attempts' => 0,
        ]);

        $this->smsService->sendOtp($phone, $otpCode);

        return [
            'message' => 'OTP sent successfully',
            'expires_in' => 600, // 10 minutes in seconds
        ];
    }

    public function verifyOtp(string $phone, string $otpCode, string $type = 'phone'): OtpVerification
    {
        $verification = OtpVerification::where('phone', $phone)
            ->where('type', $type)
            ->whereNull('verified_at')
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$verification) {
            throw ValidationException::withMessages([
                'otp_code' => ['No active OTP request found for this phone number.'],
            ]);
        }

        if ($verification->expires_at->isPast()) {
            throw ValidationException::withMessages([
                'otp_code' => ['The OTP code has expired. Please request a new one.'],
            ]);
        }

        if ($verification->attempts >= 3) {
            throw ValidationException::withMessages([
                'otp_code' => ['Too many failed attempts. This OTP is locked.'],
            ]);
        }

        if ($verification->otp_code !== $otpCode) {
            $verification->increment('attempts');
            throw ValidationException::withMessages([
                'otp_code' => ['Invalid OTP code.'],
            ]);
        }

        $verification->update([
            'verified_at' => Carbon::now(),
        ]);

        return $verification;
    }

    public function completeRegistration(string $phone, string $name, ?string $email, ?string $password): array
    {
        // Verify that the OTP has been verified
        $verification = OtpVerification::where('phone', $phone)
            ->whereNotNull('verified_at')
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$verification) {
            throw ValidationException::withMessages([
                'phone' => ['Please verify your phone number via OTP first.'],
            ]);
        }

        // Generate a random referral code
        $referralCode = strtoupper(substr(md5($phone . uniqid()), 0, 8));

        $user = User::updateOrCreate(
            ['phone' => $phone],
            [
                'name' => $name,
                'email' => $email,
                'password' => $password ? Hash::make($password) : null,
                'role' => 'customer',
                'is_active' => true,
                'is_verified' => true,
                'referral_code' => $referralCode,
            ]
        );

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'token' => $token,
            'user' => $user,
        ];
    }

    public function verifyLoginOtpAndGetToken(string $phone, string $otpCode): array
    {
        $this->verifyOtp($phone, $otpCode, 'phone');

        $user = User::where('phone', $phone)->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'phone' => ['User not registered. Please register first.'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'token' => $token,
            'user' => $user,
        ];
    }

    public function loginEmail(string $email, string $password): array
    {
        $user = User::where('email', $email)->first();

        if (!$user || !Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'token' => $token,
            'user' => $user,
        ];
    }
}
