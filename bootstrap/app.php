<?php

use App\Enums\GrpcStatus;
use App\Exceptions\HeadscaleException;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->trimStrings(except: ['body']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->throttle(fn (Throwable $exception) => $exception instanceof HeadscaleException
            ? Limit::perMinute(2)
            : Limit::none());

        $exceptions->render(function (HeadscaleException $exception, Request $request) {
            if ($request->is('api/*')) {
                return null;
            }

            if (! $request->isMethod('GET')) {
                Inertia::flash('toast', ['type' => 'error', 'message' => $exception->userMessage()]);

                return back();
            }

            $isMissing = $exception->status === GrpcStatus::NotFound;

            return Inertia::render('errors/headscale', [
                'title' => $isMissing ? 'Not found' : 'Headscale is unavailable',
                'message' => $exception->userMessage(),
            ])->toResponse($request)->setStatusCode($isMissing ? 404 : 503);
        });
    })->create();
