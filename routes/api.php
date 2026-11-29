<?php

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\BufferDraftController;
use App\Http\Controllers\Api\NewsRadarController;
use App\Http\Controllers\Api\NewsSourceController;
use App\Http\Controllers\Api\MediaLibraryController;
use App\Http\Controllers\Api\MediaBatchUploadController;
use App\Http\Middleware\VerifyNewsRadarAdminToken;
use App\Http\Middleware\VerifyLkMediaToken;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'ok' => true,
    'app' => config('app.name'),
    'timestamp' => now()->toIso8601String(),
]));

Route::get('/v1/dashboard', DashboardController::class);
Route::get('/v1/news', [NewsRadarController::class, 'index']);

Route::get('/v1/news-sources', [NewsSourceController::class, 'index']);
Route::middleware(VerifyLkMediaToken::class)->prefix('v1/media')->group(function () {
    Route::get('/', [MediaLibraryController::class, 'index']);
    Route::post('/', [MediaLibraryController::class, 'store']);
    Route::post('/batch', [MediaBatchUploadController::class, 'store']);
    Route::get('/{publicId}', [MediaLibraryController::class, 'show']);
    Route::delete('/{publicId}', [MediaLibraryController::class, 'destroy']);
    Route::post('/buffer-draft', [BufferDraftController::class, 'store']);
});

Route::middleware(VerifyNewsRadarAdminToken::class)->prefix('v1/news-sources')->group(function () {
    Route::post('/', [NewsSourceController::class, 'store']);
    Route::patch('/{newsSource}', [NewsSourceController::class, 'update']);
    Route::delete('/{newsSource}', [NewsSourceController::class, 'destroy']);
    Route::post('/{newsSource}/fetch', [NewsSourceController::class, 'fetch']);
});
