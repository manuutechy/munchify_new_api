<?php

use App\Modules\Marketplace\Controllers\MarketplaceController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/marketplace')->middleware('auth:sanctum')->group(function () {
    Route::get('/listings', [MarketplaceController::class, 'index']);
    Route::get('/listings/{id}', [MarketplaceController::class, 'show']);
    Route::post('/listings', [MarketplaceController::class, 'store']);
    Route::patch('/listings/{id}', [MarketplaceController::class, 'update']);
    Route::delete('/listings/{id}', [MarketplaceController::class, 'destroy']);

    Route::post('/listings/{id}/offers', [MarketplaceController::class, 'makeOffer']);
    Route::get('/listings/{id}/offers', [MarketplaceController::class, 'offers']);
    Route::patch('/offers/{id}', [MarketplaceController::class, 'respondToOffer']);
});
