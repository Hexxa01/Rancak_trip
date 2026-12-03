<?php

use App\Http\Controllers\Api\V1\BusinessController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\EditorialCategoryController;
use App\Http\Controllers\Api\V1\EditorialController;
use App\Http\Controllers\Api\V1\MediaController;
use App\Http\Controllers\Api\V1\RecommendationController;
use App\Http\Controllers\Api\V1\ReviewController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:120,1')->group(function () {
    Route::get('businesses', [BusinessController::class, 'directory']);
    Route::get('businesses/{entry}', [BusinessController::class, 'show'])->whereNumber('entry');
    Route::post('businesses/{entry}/contact/{channel}', [BusinessController::class, 'contact'])->whereNumber('entry')->whereIn('channel', ['telephone', 'whatsapp']);
    Route::get('media/{asset}/{variant}', [MediaController::class, 'deliver'])->whereUuid('asset')->whereIn('variant', ['thumbnail', 'content']);
    Route::prefix('editorial/{kind}')->whereIn('kind', ['event', 'news', 'culture', 'faq'])->group(function () {
        $c = EditorialController::class;
        Route::get('/', $c.'@directory');
        Route::get('{id}', $c.'@publicDetail')->whereNumber('id');
    });
    Route::get('editorial-categories/{kind}', [EditorialCategoryController::class, 'index'])->whereIn('kind', ['event', 'news', 'culture', 'faq']);
    Route::get('help/contact', fn () => ['data' => ['support_email' => DB::table('platform_settings')->where('key', 'support_email')->value('value')]]);
    Route::get('health', [CatalogController::class, 'health']);
    Route::get('regions', [CatalogController::class, 'regions']);
    Route::get('categories', [CatalogController::class, 'categories']);
    Route::get('facilities', [CatalogController::class, 'facilities']);
    Route::get('destinations', [CatalogController::class, 'index']);
    Route::get('destinations/recommendations', RecommendationController::class)->name('recommendations');
    require __DIR__.'/traveler.php';
    require __DIR__.'/partner.php';
    require __DIR__.'/business.php';
    require __DIR__.'/ecosystem.php';
    Route::get('destinations/{destination}/reviews', [ReviewController::class, 'index'])->whereNumber('destination');
    Route::get('destinations/map', [CatalogController::class, 'map']);
    Route::post('destinations/{id}/contact', [CatalogController::class, 'contact'])->whereNumber('id');
    Route::get('destinations/{id}', [CatalogController::class, 'show']);
});
