<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\Headscale\ConfiguredApiKey;
use Inertia\Inertia;
use Inertia\Response;

class HeadscaleController extends Controller
{
    /**
     * Show how this app is connected to headscale. Only the key's prefix is
     * shown, never the key.
     */
    public function __invoke(ConfiguredApiKey $configuredKey): Response
    {
        return Inertia::render('settings/headscale', [
            'url' => config('headscale.url'),
            'driver' => config('headscale.driver'),
            'keyPrefix' => $configuredKey->displayPrefix(),
            'pollMs' => config('headscale.poll_ms'),
            'baseDomain' => config('headscale.base_domain'),
        ]);
    }
}
