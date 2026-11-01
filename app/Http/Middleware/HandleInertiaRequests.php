<?php

namespace App\Http\Middleware;

use App\Services\Headscale\HeadscaleStatusChecker;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            ...($request->user() ? $this->headscaleProps() : []),
        ];
    }

    /**
     * Define the headscale props for signed-in pages. The API key must never be
     * added here: everything shared is sent to the browser.
     *
     * @return array<string, mixed>
     */
    private function headscaleProps(): array
    {
        return [
            'headscale' => [
                'usesFakeData' => config('headscale.driver') === 'fake',
                'pollMs' => config('headscale.poll_ms'),
                'baseDomain' => config('headscale.base_domain'),
            ],
            'headscaleStatus' => Inertia::defer(
                fn () => app(HeadscaleStatusChecker::class)->check(),
                group: 'headscale',
            ),
        ];
    }
}
