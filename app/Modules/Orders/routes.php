<?php

use App\Modules\Orders\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/orders')->middleware('auth:sanctum')->group(function () {
    Route::post('/', [OrderController::class, 'place']);
    Route::get('/', [OrderController::class, 'history']);
    Route::post('/group', [OrderController::class, 'createGroup']);
    Route::post('/group/{id}/join', [OrderController::class, 'joinGroup']);
    Route::get('/group/{id}', [OrderController::class, 'groupState']);

    Route::get('/{id}', [OrderController::class, 'detail']);
    Route::post('/{id}/cancel', [OrderController::class, 'cancel']);
    Route::post('/{id}/reorder', [OrderController::class, 'reorder']);
    Route::get('/{id}/tracking', [OrderController::class, 'tracking']);
    Route::post('/{id}/review', [OrderController::class, 'review']);
});
