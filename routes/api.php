<?php

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\NewsRadarController;
use App\Http\Controllers\Api\NewsSourceController;
use App\Http\Middleware\VerifyNewsRadarAdminToken;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'ok' => true,
    'app' => config('app.name'),
    'timestamp' => now()->toIso8601String(),
]));

Route::get('/v1/dashboard', DashboardController::class);
Route::get('/v1/news', [NewsRadarController::class, 'index']);

Route::get('/v1/news-sources', [NewsSourceController::class, 'index']);
Route::middleware(VerifyNewsRadarAdminToken::class)->prefix('v1/news-sources')->group(function () {
    Route::post('/', [NewsSourceController::class, 'store']);
    Route::patch('/{newsSource}', [NewsSourceController::class, 'update']);
    Route::delete('/{newsSource}', [NewsSourceController::class, 'destroy']);
    Route::post('/{newsSource}/fetch', [NewsSourceController::class, 'fetch']);
});
