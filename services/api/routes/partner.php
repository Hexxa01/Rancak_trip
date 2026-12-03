<?php

use App\Http\Controllers\Api\V1\ModerationController;
use App\Http\Controllers\Api\V1\OrganizationController;
use App\Http\Controllers\Api\V1\PublishingController;
use Illuminate\Support\Facades\Route;

Route::post('partner/onboarding', [OrganizationController::class, 'onboard'])->middleware('traveler.session:WISATAWAN');
Route::middleware('traveler.session')->group(function () {
    Route::get('notifications', [ModerationController::class, 'notifications']);
    Route::put('notifications/read-all', [ModerationController::class, 'readAll']);
    Route::put('notifications/{id}/read', [ModerationController::class, 'read'])->whereNumber('id');
});
Route::prefix('partner/organizations')->middleware('traveler.session:POKDARWIS')->group(function () {
    Route::get('/', [OrganizationController::class, 'index']);
    Route::prefix('{organization}')->whereNumber('organization')->group(function () {
        Route::patch('/', [OrganizationController::class, 'update']);
        Route::get('destinations', [PublishingController::class, 'index']);
        Route::post('destinations', [PublishingController::class, 'create']);
        Route::get('destinations/{destination}', [PublishingController::class, 'detail'])->whereNumber('destination');
        Route::put('destinations/{destination}/status', [PublishingController::class, 'status'])->whereNumber('destination');
        Route::post('destinations/{destination}/{action}', [PublishingController::class, 'change'])->whereNumber('destination')->whereIn('action', ['draft', 'publish', 'archive']);
    });
});
Route::prefix('moderation')->middleware('traveler.session:SUPER_ADMIN')->group(function () {
    Route::get('{resource}', [ModerationController::class, 'index'])->whereIn('resource', ['organizations', 'destinations', 'audit']);
    Route::get('{resource}/{id}', [ModerationController::class, 'detail'])->whereIn('resource', ['organizations', 'destinations'])->whereNumber('id');
    Route::post('{resource}/{id}/{action}', [ModerationController::class, 'change'])->whereIn('resource', ['organizations', 'destinations'])->whereNumber('id')->whereIn('action', ['restrict', 'restore']);
});
