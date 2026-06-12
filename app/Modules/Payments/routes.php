<?php

use App\Modules\Payments\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

// Public routes for M-Pesa callbacks (Daraja hits these directly)
Route::post('api/v1/payments/mpesa/callback', [PaymentController::class, 'callback']);
Route::post('api/v1/payments/mpesa/b2c/callback', [PaymentController::class, 'b2cCallback']);

// Authenticated routes
Route::prefix('api/v1/payments')->middleware('auth:sanctum')->group(function () {
    Route::post('/mpesa/stk-push', [PaymentController::class, 'stkPush']);
    Route::post('/wallet/pay', [PaymentController::class, 'payWithWallet']);
    Route::post('/split/initiate', [PaymentController::class, 'initiateSplit']);
    Route::post('/split/{id}/pay', [PaymentController::class, 'paySplitShare']);
    Route::post('/promo/validate', [PaymentController::class, 'validatePromo']);
});
