<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Driver
    |--------------------------------------------------------------------------
    |
    | "http" talks to a real headscale server. "fake" uses local fixtures so
    | the whole UI works with no server. There is deliberately no fallback to
    | "fake", so a misconfigured deployment can never show made-up data.
    |
    */

    'driver' => env('HEADSCALE_DRIVER', 'http'),

    /*
    |--------------------------------------------------------------------------
    | Server
    |--------------------------------------------------------------------------
    |
    | The API key is a full-admin credential. It is read only by the service
    | provider that builds the HTTP client and must never reach the browser.
    |
    */

    'url' => rtrim((string) env('HEADSCALE_URL', ''), '/'),

    'key' => env('HEADSCALE_API_KEY'),

    'insecure_tls' => (bool) env('HEADSCALE_INSECURE_TLS', false),

    /*
    |--------------------------------------------------------------------------
    | Display
    |--------------------------------------------------------------------------
    |
    | The API does not expose the tailnet base domain, so it is configured here
    | to show MagicDNS-style names. The poll interval drives live-updating pages.
    |
    */

    'base_domain' => env('HEADSCALE_BASE_DOMAIN'),

    'poll_ms' => (int) env('HEADSCALE_POLL_MS', 8000),

    /*
    |--------------------------------------------------------------------------
    | Homepage Integration
    |--------------------------------------------------------------------------
    |
    | Bearer token guarding the summary endpoint used by a gethomepage widget.
    |
    */

    'homepage_api_token' => env('HOMEPAGE_API_TOKEN'),

];
