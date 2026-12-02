<?php

use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\RecommendationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:120,1')->group(function () {
    Route::get('health', [CatalogController::class, 'health']);
    Route::get('regions', [CatalogController::class, 'regions']);
    Route::get('categories', [CatalogController::class, 'categories']);
    Route::get('facilities', [CatalogController::class, 'facilities']);
    Route::get('destinations', [CatalogController::class, 'index']);
    Route::get('destinations/recommendations', RecommendationController::class)->name('recommendations');
    require __DIR__.'/traveler.php';
    require __DIR__.'/partner.php';
    Route::get('destinations/map', [CatalogController::class, 'map']);
    Route::post('destinations/{id}/contact', [CatalogController::class, 'contact'])->whereNumber('id');
    Route::get('destinations/{id}', [CatalogController::class, 'show']);
});
