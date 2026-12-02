<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\FavoriteController;
use App\Http\Controllers\Api\V1\ItineraryController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::middleware('throttle:account')->group(function () {
        Route::post('register', [AccountController::class, 'register']);
        Route::post('login', [AccountController::class, 'login']);
        Route::post('forgot-password', [AccountController::class, 'forgot']);
        Route::post('reset-password', [AccountController::class, 'reset']);
    });
    Route::middleware('traveler.session')->group(function () {
        Route::get('admin-access', [AccountController::class, 'adminAccess'])->middleware('traveler.session:SUPER_ADMIN');
        Route::get('me', [AccountController::class, 'me']);
        Route::patch('me', [AccountController::class, 'update']);
        Route::get('roles', [AccountController::class, 'roles']);
        Route::post('logout', [AccountController::class, 'logout']);
        Route::middleware('throttle:account')->group(function () {
            Route::post('renew', [AccountController::class, 'renew']);
            Route::post('select-role', [AccountController::class, 'selectRole']);
            Route::post('send-verification', [AccountController::class, 'resend']);
            Route::post('verify-email', [AccountController::class, 'verify']);
        });
    });
});

Route::prefix('me')->middleware('traveler.session:WISATAWAN')->group(function () {
    Route::get('favorites', [FavoriteController::class, 'index']);
    Route::get('favorites/{destination}', [FavoriteController::class, 'show'])->where('destination', '[0-9]{1,18}');
    Route::put('favorites/{destination}', [FavoriteController::class, 'store'])->where('destination', '[0-9]{1,18}');
    Route::delete('favorites/{destination}', [FavoriteController::class, 'destroy'])->where('destination', '[0-9]{1,18}');
    Route::get('itineraries', [ItineraryController::class, 'index']);
    Route::post('itineraries', [ItineraryController::class, 'store']);
    Route::get('itineraries/{itinerary}', [ItineraryController::class, 'show'])->where('itinerary', '[0-9]{1,18}');
    Route::patch('itineraries/{itinerary}', [ItineraryController::class, 'update'])->where('itinerary', '[0-9]{1,18}');
    Route::delete('itineraries/{itinerary}', [ItineraryController::class, 'destroy'])->where('itinerary', '[0-9]{1,18}');
});
