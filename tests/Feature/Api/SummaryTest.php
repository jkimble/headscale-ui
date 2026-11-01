<?php

use Illuminate\Support\Facades\Http;

test('the endpoint does not exist until a token is configured', function (?string $token) {
    config(['headscale.homepage_api_token' => $token]);

    $this->getJson('/api/summary')->assertNotFound();
    $this->withToken('')->getJson('/api/summary')->assertNotFound();
})->with([null, '']);

test('it refuses a missing or wrong token', function () {
    config(['headscale.homepage_api_token' => 'right-token']);

    $this->getJson('/api/summary')->assertUnauthorized();
    $this->withToken('wrong-token')->getJson('/api/summary')->assertUnauthorized();
});

test('it reports counts for the right token, with no login', function () {
    config(['headscale.homepage_api_token' => 'right-token']);

    $this->withToken('right-token')
        ->getJson('/api/summary')
        ->assertOk()
        ->assertJsonStructure([
            'totalNodes',
            'onlineNodes',
            'offlineNodes',
            'exitNodes',
            'subnetRouters',
            'users',
            'activePreAuthKeys',
            'activeApiKeys',
            'pendingRoutes',
        ])
        ->assertJsonPath('totalNodes', 9);
});

test('it says so when headscale is down, without leaking the key', function () {
    config(['headscale.homepage_api_token' => 'right-token']);

    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/*' => Http::failedConnection()]);

    $this->withToken('right-token')
        ->getJson('/api/summary')
        ->assertStatus(503)
        ->assertExactJson(['error' => 'Headscale is unavailable.']);
});
