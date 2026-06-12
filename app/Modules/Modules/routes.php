<?php

use App\Modules\Auth\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/admin')->middleware('auth:sanctum')->group(function () {
    Route::get('/overview', [AdminController::class, 'overview']);
    Route::get('/users', [AdminController::class, 'users']);
    Route::patch('/vendors/{id}/approve', [AdminController::class, 'approveVendor']);
    Route::patch('/vendors/{id}/reject', [AdminController::class, 'rejectVendor']);
    Route::patch('/feature-flags/{key}', [AdminController::class, 'toggleFeatureFlag']);
});
