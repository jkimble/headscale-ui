<?php

use App\Http\Controllers\Settings\HeadscaleController;
use App\Http\Controllers\Settings\MailController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');

    Route::get('settings/headscale', HeadscaleController::class)->name('headscale.show');

    Route::middleware(RequirePassword::class)->group(function () {
        Route::get('settings/mail', [MailController::class, 'edit'])->name('mail.edit');
        Route::put('settings/mail', [MailController::class, 'update'])->name('mail.update');
        Route::delete('settings/mail', [MailController::class, 'destroy'])->name('mail.destroy');
        Route::post('settings/mail/test', [MailController::class, 'test'])
            ->middleware('throttle:6,1')
            ->name('mail.test');
    });
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
