<?php

use App\Http\Controllers\Api\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'ok' => true,
    'app' => config('app.name'),
    'timestamp' => now()->toIso8601String(),
]));

Route::get('/v1/dashboard', DashboardController::class);\nRoute::get('/v1/news', [NewsRadarController::class, 'index']);
