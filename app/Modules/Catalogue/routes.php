<?php

use App\Modules\Catalogue\Controllers\DiscoveryController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->group(function () {
    Route::get('/modules', [DiscoveryController::class, 'modules']);
    Route::get('/campuses', [DiscoveryController::class, 'campuses']);
    Route::get('/feed', [DiscoveryController::class, 'feed']);
    Route::get('/search', [DiscoveryController::class, 'search']);
    Route::get('/vendors', [DiscoveryController::class, 'vendors']);
    Route::get('/vendors/{slug}', [DiscoveryController::class, 'vendorStorefront']);
    Route::get('/vendors/{slug}/products', [DiscoveryController::class, 'vendorProducts']);
    Route::get('/vendors/{id}/reviews', [DiscoveryController::class, 'vendorReviews']);
});
