<?php

namespace App\Providers;

use App\Exceptions\HeadscaleConfigurationException;
use App\Services\Headscale\FakeHeadscaleClient;
use App\Services\Headscale\HeadscaleClient;
use App\Services\Headscale\HttpHeadscaleClient;
use Illuminate\Support\ServiceProvider;

class HeadscaleServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(HeadscaleClient::class, function (): HeadscaleClient {
            $this->assertConfigured();

            return match (config('headscale.driver')) {
                'fake' => new FakeHeadscaleClient,
                default => new HttpHeadscaleClient(
                    config()->string('headscale.url'),
                    config()->string('headscale.key'),
                    config()->boolean('headscale.insecure_tls'),
                ),
            };
        });
    }

    /**
     * Bootstrap any application services.
     *
     * Console commands are exempt so that tooling such as package discovery and
     * config caching runs without a server. They still fail on first client use.
     */
    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            $this->assertConfigured();
        }
    }

    /**
     * Fail with a clear message rather than with an obscure error on first use.
     *
     * @throws HeadscaleConfigurationException
     */
    private function assertConfigured(): void
    {
        $driver = config('headscale.driver');

        if (! in_array($driver, ['http', 'fake'], true)) {
            throw new HeadscaleConfigurationException('HEADSCALE_DRIVER must be either "http" or "fake".');
        }

        if ($driver === 'fake') {
            return;
        }

        if (filter_var(config('headscale.url'), FILTER_VALIDATE_URL) === false) {
            throw new HeadscaleConfigurationException('HEADSCALE_URL must be a full URL when HEADSCALE_DRIVER is "http".');
        }

        if (blank(config('headscale.key'))) {
            throw new HeadscaleConfigurationException('HEADSCALE_API_KEY is required when HEADSCALE_DRIVER is "http".');
        }
    }
}
