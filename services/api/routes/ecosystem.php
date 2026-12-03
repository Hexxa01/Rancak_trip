<?php

use App\Http\Controllers\Api\V1\AdministrationController;
use App\Http\Controllers\Api\V1\AnalyticsController;
use App\Http\Controllers\Api\V1\CaseController;
use App\Http\Controllers\Api\V1\EditorialCategoryController;
use App\Http\Controllers\Api\V1\EditorialController;
use App\Http\Controllers\Api\V1\MediaController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\TicketController;
use Illuminate\Support\Facades\Route;

Route::middleware('traveler.session:WISATAWAN')->group(function () {
    Route::get('me/reviews', [ReviewController::class, 'own']);
    Route::get('me/destinations/{destination}/review', [ReviewController::class, 'ownAt'])->whereNumber('destination');
    Route::put('me/destinations/{destination}/review', [ReviewController::class, 'save'])->whereNumber('destination')->middleware('throttle:12,1,ulasan:');
    Route::delete('me/destinations/{destination}/review', [ReviewController::class, 'remove'])->whereNumber('destination');
});

foreach (['me' => 'traveler.session', 'administration' => 'traveler.session:SUPER_ADMIN'] as $prefix => $guard) {
    Route::prefix("$prefix/tickets")->middleware($guard)->group(function () use ($prefix) {
        $controller = TicketController::class;
        Route::get('/', $controller.'@index');
        if ($prefix === 'me') {
            Route::post('/', $controller.'@create')->middleware('throttle:8,1,tiket:');
        }
        Route::get('{id}', $controller.'@show')->whereNumber('id');
        Route::post('{id}/updates', $controller.'@update')->whereNumber('id')->middleware('throttle:20,1,tiket-update:');
    });
}

Route::prefix('administration/editorial/{kind}')->whereIn('kind', ['event', 'news', 'culture', 'faq'])->middleware('traveler.session:SUPER_ADMIN')->group(function () {
    $c = EditorialController::class;
    Route::get('/', $c.'@manage');
    Route::post('/', $c.'@create');
    Route::get('{id}', $c.'@detail')->whereNumber('id');
    Route::post('{id}/{action}', $c.'@change')->whereNumber('id')->whereIn('action', ['draft', 'publish', 'archive']);
});

Route::middleware('traveler.session')->prefix('me/reports')->group(function () {
    $c = CaseController::class;
    Route::get('/', $c.'@mine');
    Route::post('/', $c.'@submit')->middleware('throttle:8,1,laporan:');
});
Route::middleware('traveler.session:SUPER_ADMIN')->prefix('administration/cases')->group(function () {
    $c = CaseController::class;
    Route::get('/', $c.'@index');
    Route::post('/', $c.'@submit');
    Route::get('{id}', $c.'@detail')->whereNumber('id');
    Route::post('{id}/{action}', $c.'@action')->whereNumber('id')->whereIn('action', ['inspect', 'note', 'hide', 'restore', 'resolve', 'dismiss']);
});

Route::middleware('traveler.session:SUPER_ADMIN')->prefix('administration')->group(function () {
    $c = AdministrationController::class;
    Route::get('users', $c.'@users');
    Route::get('users/{id}', $c.'@user')->whereNumber('id');
    Route::post('users/{id}/{action}', $c.'@changeUser')->whereNumber('id')->whereIn('action', ['suspend', 'restore', 'revoke', 'role-suspend', 'role-restore']);
    Route::get('master/{type}', $c.'@masters')->whereIn('type', ['categories', 'facilities']);
    Route::post('master/{type}/{id?}', $c.'@master')->whereIn('type', ['categories', 'facilities'])->whereNumber('id');
    Route::get('settings', $c.'@settings');
    Route::put('settings', $c.'@setting');
    Route::get('audit', $c.'@audit');
});

Route::get('administration/overview', [AnalyticsController::class, 'overview'])->middleware('traveler.session:SUPER_ADMIN');
foreach (['partner' => 'POKDARWIS', 'umkm' => 'UMKM'] as $prefix => $role) {
    Route::get("$prefix/organizations/{organization}/statistics", [AnalyticsController::class, 'partner'])->middleware("traveler.session:$role")->whereNumber('organization');
}

Route::middleware('traveler.session:SUPER_ADMIN')->prefix('administration/editorial-media')->group(function () {
    $c = MediaController::class;
    Route::get('{id}', $c.'@editorialIndex')->whereNumber('id');
    Route::post('{id}', $c.'@editorialStart')->whereNumber('id');
});

Route::get('administration/reviews', [CaseController::class, 'reviewIndex'])->middleware('traveler.session:SUPER_ADMIN');

Route::middleware('traveler.session:SUPER_ADMIN')->prefix('administration/editorial-categories/{kind}')->whereIn('kind', ['event', 'news', 'culture', 'faq'])->group(function () {
    $c = EditorialCategoryController::class;
    Route::get('/', $c.'@index');
    Route::post('{id?}', $c.'@save')->whereNumber('id');
});
