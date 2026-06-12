<?php

use App\Modules\Delivery\Controllers\DeliveryController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/rider')->middleware('auth:sanctum')->group(function () {
    Route::patch('/status', [DeliveryController::class, 'toggleOnline']);
    Route::patch('/location', [DeliveryController::class, 'updateLocation']);
    Route::patch('/zone', [DeliveryController::class, 'setZone']);
    Route::get('/deliveries', [DeliveryController::class, 'deliveries']);
    Route::patch('/deliveries/{id}/accept', [DeliveryController::class, 'acceptDelivery']);
    Route::patch('/deliveries/{id}/pickup', [DeliveryController::class, 'confirmPickup']);
    Route::patch('/deliveries/{id}/deliver', [DeliveryController::class, 'confirmDelivery']);
});
