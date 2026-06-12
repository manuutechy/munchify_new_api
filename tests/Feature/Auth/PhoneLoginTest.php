<?php

use App\Modules\Auth\Models\OtpVerification;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('sends otp to valid phone number', function () {
    $response = $this->postJson('/api/v1/auth/register/phone', [
        'phone' => '0712345678'
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'message' => 'OTP code sent successfully.'
    ]);
    $response->assertJsonStructure([
        'success',
        'data' => ['message', 'expires_in'],
        'message'
    ]);
});

it('rejects invalid phone number verification without active request', function () {
    $response = $this->postJson('/api/v1/auth/register/verify-otp', [
        'phone' => '0712345678',
        'otp_code' => '111111',
    ]);

    $response->assertStatus(422);
    $response->assertJson([
        'success' => false,
        'code' => 'VALIDATION_ERROR'
    ]);
});

it('verifies valid otp successfully', function () {
    // Generate active OTP request
    $phone = '0712345678';
    OtpVerification::create([
        'phone' => $phone,
        'otp_code' => '123456',
        'type' => 'phone',
        'expires_at' => now()->addMinutes(10),
        'attempts' => 0,
    ]);

    $response = $this->postJson('/api/v1/auth/register/verify-otp', [
        'phone' => $phone,
        'otp_code' => '123456',
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'message' => 'OTP verified successfully.'
    ]);
});

it('completes registration after otp verification', function () {
    $phone = '0712345678';
    
    // Generate verified OTP record
    OtpVerification::create([
        'phone' => $phone,
        'otp_code' => '123456',
        'type' => 'phone',
        'expires_at' => now()->addMinutes(10),
        'verified_at' => now(),
        'attempts' => 0,
    ]);

    $response = $this->postJson('/api/v1/auth/register/complete', [
        'phone' => $phone,
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => 'secret123',
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'message' => 'Registration completed successfully.'
    ]);
    $response->assertJsonStructure([
        'success',
        'data' => [
            'token',
            'user' => ['id', 'name', 'phone', 'email']
        ],
        'message'
    ]);
});
