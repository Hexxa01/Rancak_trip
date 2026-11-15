<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['data' => ['service' => 'Rancak Trip API', 'health' => '/api/v1/health']]));
