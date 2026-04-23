<?php

use Illuminate\Support\Facades\Route;

// Health check for load balancers / uptime monitors
Route::get('/', fn () => response()->json([
    'name'    => config('app.name'),
    'status'  => 'ok',
    'version' => '1.0.0',
]));
