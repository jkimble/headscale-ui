<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceBulkController;
use App\Http\Controllers\DeviceController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('devices', [DeviceController::class, 'index'])->name('devices.index');
    Route::post('devices/bulk/tags', [DeviceBulkController::class, 'updateTags'])->name('devices.bulk.tags');

    Route::middleware(RequirePassword::class)->group(function () {
        Route::post('devices/bulk/expire', [DeviceBulkController::class, 'expire'])->name('devices.bulk.expire');
        Route::delete('devices/bulk', [DeviceBulkController::class, 'destroy'])->name('devices.bulk.destroy');
    });

    Route::prefix('devices/{node}')->whereNumber('node')->group(function () {
        Route::get('/', [DeviceController::class, 'show'])->name('devices.show');
        Route::post('rename', [DeviceController::class, 'rename'])->name('devices.rename');
        Route::post('tags', [DeviceController::class, 'updateTags'])->name('devices.tags');
        Route::post('routes', [DeviceController::class, 'updateRoutes'])->name('devices.routes');

        Route::middleware(RequirePassword::class)->group(function () {
            Route::post('expire', [DeviceController::class, 'expire'])->name('devices.expire');
            Route::delete('/', [DeviceController::class, 'destroy'])->name('devices.destroy');
        });
    });
});

require __DIR__.'/settings.php';
