<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['data' => ['service' => 'Rancak Trip API', 'health' => '/api/v1/health']]));

Route::view('/wisata/peta', 'map')->middleware('throttle:120,1');
Route::get('/wisata', fn () => response()->view('traveler')->withHeaders([
    'Cache-Control' => 'no-store',
    'Content-Security-Policy' => "default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'",
    'Referrer-Policy' => 'no-referrer',
    'X-Content-Type-Options' => 'nosniff',
]));
Route::prefix('wisata/api')->middleware('throttle:120,1')->group(function () {
    require __DIR__.'/traveler.php';
    require __DIR__.'/partner.php';
    require __DIR__.'/business.php';
    require __DIR__.'/ecosystem.php';
});
