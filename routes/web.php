<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Admin Authentication Routes
Route::prefix(env('ADMIN_PREFIX', 'admin'))->group(function () {
    Route::get('/login', [\App\Http\Controllers\Admin\SettingsController::class, 'loginIndex'])->name('admin.login.index');
    Route::post('/login', [\App\Http\Controllers\Admin\SettingsController::class, 'loginSave'])->name('admin.login.save');
    Route::post('/logout', [\App\Http\Controllers\Admin\SettingsController::class, 'logout'])->name('admin.logout');

    // Protected Admin Routes
    Route::middleware([\App\Http\Middleware\AdminAuthMiddleware::class])->group(function () {
        Route::get('/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'dashboardIndex'])->name('admin.settings.index');
        Route::post('/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'dashboardSave'])->name('admin.settings.save');
        
        // Diagnostic Tests
        Route::post('/test/gold', [\App\Http\Controllers\Admin\DiagnosticsController::class, 'testGold'])->name('admin.test.gold');
        Route::post('/test/shopify', [\App\Http\Controllers\Admin\DiagnosticsController::class, 'testShopify'])->name('admin.test.shopify');
        Route::post('/test/system', [\App\Http\Controllers\Admin\DiagnosticsController::class, 'testSystem'])->name('admin.test.system');
    });
});
