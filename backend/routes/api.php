<?php

use App\\Http\\Controllers\\Api\\DashboardController;
use Illuminate\\Support\\Facades\\Route;

Route::get('/health', fn () => response()->json([
    'ok' => true,
    'app' => config('app.name'),
    'timestamp' => now()->toIso8601String(),
]));

Route::middleware('auth:sanctum')->prefix('v1')->group(function () {
    Route::get('/dashboard', DashboardController::class);
});
