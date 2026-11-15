<?php

use App\Http\Controllers\Api\V1\CatalogController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:120,1')->group(function () {
    Route::get('health', [CatalogController::class, 'health']);
    Route::get('regions', [CatalogController::class, 'regions']);
    Route::get('categories', [CatalogController::class, 'categories']);
    Route::get('facilities', [CatalogController::class, 'facilities']);
    Route::get('destinations', [CatalogController::class, 'index']);
    Route::get('destinations/{id}', [CatalogController::class, 'show']);
});
