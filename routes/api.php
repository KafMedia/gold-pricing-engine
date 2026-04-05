<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\HealthCheckController;
use App\Http\Controllers\Api\SystemControlController;
use App\Http\Middleware\VerifyAdminSecret;

// Unsecured or Token/IP native public health mappings
Route::get('/health', [HealthCheckController::class, 'ping']);

// Admin Secure bounded endpoints
Route::middleware([VerifyAdminSecret::class])->group(function () {
    Route::post('/freeze', [SystemControlController::class, 'freeze']);
    Route::post('/unfreeze', [SystemControlController::class, 'unfreeze']);
    Route::post('/dlq/replay', [SystemControlController::class, 'replay']);
});
