<?php

use App\Http\Controllers\Api\V1\BusinessController;
use App\Http\Controllers\Api\V1\MediaController;
use App\Http\Controllers\Api\V1\ModerationController;
use App\Http\Controllers\Api\V1\OrganizationController;
use Illuminate\Support\Facades\Route;

Route::post('umkm/onboarding', [OrganizationController::class, 'onboard'])->middleware('traveler.session:WISATAWAN');
Route::middleware('traveler.session:UMKM')->prefix('umkm/organizations')->group(function () {
    Route::get('/', [BusinessController::class, 'organizations']);
    Route::prefix('{organization}')->whereNumber('organization')->group(function () {
        Route::get('analytics', [BusinessController::class, 'analytics']);
        Route::get('entries', [BusinessController::class, 'manage']);
        Route::post('entries', [BusinessController::class, 'create']);
        Route::get('entries/{entry}', [BusinessController::class, 'detail'])->whereNumber('entry');
        Route::post('entries/{entry}/{action}', [BusinessController::class, 'change'])->whereNumber('entry')->whereIn('action', ['draft', 'publish', 'archive', 'delete']);
    });
});
Route::middleware('traveler.session')->group(function () {
    Route::prefix('organizations/{organization}/{target}/{id}/media')->whereNumber('organization')->whereNumber('id')->whereIn('target', ['destinations', 'entries'])->group(function () {
        Route::get('/', [MediaController::class, 'index']);
        Route::post('/', [MediaController::class, 'start']);
    });
    Route::get('assets/{asset}', [MediaController::class, 'status'])->whereUuid('asset');
    Route::post('assets/{asset}/upload', [MediaController::class, 'upload'])->whereUuid('asset');
    Route::get('assets/{asset}/{variant}', [MediaController::class, 'preview'])->whereUuid('asset')->whereIn('variant', ['content', 'thumbnail']);
    Route::post('assets/{asset}/{action}', [MediaController::class, 'action'])->whereUuid('asset')->whereIn('action', ['retry', 'remove']);
});
Route::middleware('traveler.session:SUPER_ADMIN')->prefix('moderation/catalog')->group(function () {
    Route::get('organizations/{organization}/analytics', [BusinessController::class, 'adminAnalytics'])->whereNumber('organization');
    $controller = ModerationController::class;
    Route::get('{resource}', [$controller, 'catalogIndex'])->whereIn('resource', ['assets', 'entries']);
    Route::get('assets/{asset}/preview/{variant}', [MediaController::class, 'adminPreview'])->whereUuid('asset')->whereIn('variant', ['thumbnail', 'content']);
    Route::get('{resource}/{id}', [$controller, 'catalogDetail'])->whereIn('resource', ['assets', 'entries']);
    Route::post('{resource}/{id}/{action}', [$controller, 'catalogAction'])->whereIn('resource', ['assets', 'entries'])->whereIn('action', ['restrict', 'restore']);
});
