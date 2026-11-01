<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;

const LEAK_TEST_API_KEY = 'hskey-api-test-do-not-leak';

test('the api key never appears in a full page or deferred response', function (array $health, int $status) {
    useHeadscaleHttpDriver();

    Http::fake([
        'headscale.test/api/v1/health' => Http::response($health, $status),
        'headscale.test/api/v1/node' => Http::response(['nodes' => [nodePayload()]]),
        'headscale.test/api/v1/user' => Http::response(['users' => [userPayload()]]),
        'headscale.test/api/v1/preauthkey' => Http::response(['preAuthKeys' => []]),
        'headscale.test/api/v1/apikey' => Http::response(['apiKeys' => []]),
    ]);

    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))->assertOk()->assertDontSee(LEAK_TEST_API_KEY);

    $this->withHeaders(partialReloadHeaders('dashboard', 'overview,headscaleStatus'))
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee(LEAK_TEST_API_KEY);
})->with([
    'server healthy' => [['databaseConnectivity' => true], 200],
    'api key rejected' => [[], 401],
]);

test('the api key is never written into a failure message', function () {
    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/api/v1/node' => Http::response(['code' => 16, 'message' => 'unauthorized'], 401)]);

    $this->actingAs(User::factory()->create())
        ->withHeaders(partialReloadHeaders('dashboard', 'overview'))
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee(LEAK_TEST_API_KEY);
});
