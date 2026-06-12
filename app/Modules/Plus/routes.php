<?php

use App\Modules\Plus\Controllers\PlusController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/plus')->middleware('auth:sanctum')->group(function () {
    Route::get('/plans', [PlusController::class, 'plans']);
    Route::post('/subscribe', [PlusController::class, 'subscribe']);
    Route::get('/subscription', [PlusController::class, 'subscription']);
    Route::post('/subscription/pause', [PlusController::class, 'pause']);
    Route::post('/subscription/cancel', [PlusController::class, 'cancel']);
});
