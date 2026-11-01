<?php

use App\Exceptions\HeadscaleConfigurationException;
use App\Services\Headscale\FakeHeadscaleClient;
use App\Services\Headscale\HeadscaleClient;
use App\Services\Headscale\HttpHeadscaleClient;

beforeEach(function () {
    app()->forgetInstance(HeadscaleClient::class);
});

test('the driver selects the client', function (string $driver, string $client) {
    config(['headscale.driver' => $driver]);

    expect(app(HeadscaleClient::class))->toBeInstanceOf($client);
})->with([
    'http' => ['http', HttpHeadscaleClient::class],
    'fake' => ['fake', FakeHeadscaleClient::class],
]);

test('the fake driver needs no server settings', function () {
    config(['headscale.driver' => 'fake', 'headscale.url' => '', 'headscale.key' => null]);

    expect(app(HeadscaleClient::class))->toBeInstanceOf(FakeHeadscaleClient::class);
});

test('invalid configuration fails with a clear message', function (array $config, string $message) {
    config($config);

    expect(fn () => app(HeadscaleClient::class))->toThrow(HeadscaleConfigurationException::class, $message);
})->with([
    'unknown driver' => [['headscale.driver' => 'mock'], 'HEADSCALE_DRIVER must be either'],
    'missing url' => [['headscale.driver' => 'http', 'headscale.url' => ''], 'HEADSCALE_URL must be a full URL'],
    'missing key' => [['headscale.driver' => 'http', 'headscale.key' => ''], 'HEADSCALE_API_KEY is required'],
]);
