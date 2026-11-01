<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\ApiKeyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceBulkController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\PolicyController;
use App\Http\Controllers\PreAuthKeyController;
use App\Http\Controllers\RegisterDeviceController;
use App\Http\Controllers\RouteController;
use App\Http\Controllers\UserController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::post('users', [UserController::class, 'store'])->name('users.store');
    Route::get('users/{user}', [UserController::class, 'show'])->whereNumber('user')->name('users.show');
    Route::post('users/{user}/rename', [UserController::class, 'rename'])->whereNumber('user')->name('users.rename');
    Route::delete('users/{user}', [UserController::class, 'destroy'])
        ->whereNumber('user')
        ->middleware(RequirePassword::class)
        ->name('users.destroy');

    Route::get('pre-auth-keys', [PreAuthKeyController::class, 'index'])->name('pre-auth-keys.index');
    Route::post('pre-auth-keys', [PreAuthKeyController::class, 'store'])->name('pre-auth-keys.store');
    Route::post('pre-auth-keys/{preAuthKey}/expire', [PreAuthKeyController::class, 'expire'])
        ->whereNumber('preAuthKey')
        ->name('pre-auth-keys.expire');
    Route::delete('pre-auth-keys/{preAuthKey}', [PreAuthKeyController::class, 'destroy'])
        ->whereNumber('preAuthKey')
        ->name('pre-auth-keys.destroy');

    Route::get('activity', ActivityController::class)->name('activity.index');

    Route::get('api-keys', [ApiKeyController::class, 'index'])->name('api-keys.index');

    Route::middleware(RequirePassword::class)->group(function () {
        Route::post('api-keys', [ApiKeyController::class, 'store'])->name('api-keys.store');
        Route::post('api-keys/{apiKey}/expire', [ApiKeyController::class, 'expire'])
            ->whereNumber('apiKey')
            ->name('api-keys.expire');
        Route::delete('api-keys/{apiKey}', [ApiKeyController::class, 'destroy'])
            ->whereNumber('apiKey')
            ->name('api-keys.destroy');
    });

    Route::get('register-device', [RegisterDeviceController::class, 'index'])->name('register-device.index');
    Route::post('register-device', [RegisterDeviceController::class, 'register'])->name('register-device.store');
    Route::post('register-device/approve', [RegisterDeviceController::class, 'approve'])->name('register-device.approve');
    Route::post('register-device/reject', [RegisterDeviceController::class, 'reject'])->name('register-device.reject');

    Route::get('maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
    Route::post('maintenance/backfill', [MaintenanceController::class, 'backfill'])
        ->middleware(RequirePassword::class)
        ->name('maintenance.backfill');
    Route::post('maintenance/seed', [MaintenanceController::class, 'seed'])->name('maintenance.seed');

    Route::get('policy', [PolicyController::class, 'index'])->name('policy.index');
    Route::post('policy/check', [PolicyController::class, 'check'])->name('policy.check');
    Route::put('policy', [PolicyController::class, 'update'])
        ->middleware(RequirePassword::class)
        ->name('policy.update');

    Route::get('routes', [RouteController::class, 'index'])->name('routes.index');
    Route::post('routes/approve', [RouteController::class, 'approve'])->name('routes.approve');
    Route::post('routes/approve-many', [RouteController::class, 'approveMany'])->name('routes.approve-many');
    Route::post('routes/revoke', [RouteController::class, 'revoke'])->name('routes.revoke');
    Route::post('routes/exit-nodes/{node}', [RouteController::class, 'setExitNode'])
        ->whereNumber('node')
        ->name('routes.exit-node');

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
