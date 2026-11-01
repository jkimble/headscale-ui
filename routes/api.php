<?php

use App\Http\Controllers\Api\SummaryController;
use App\Http\Middleware\EnsureHomepageToken;
use Illuminate\Support\Facades\Route;

Route::get('summary', SummaryController::class)
    ->middleware([EnsureHomepageToken::class, 'throttle:60,1'])
    ->name('api.summary');
