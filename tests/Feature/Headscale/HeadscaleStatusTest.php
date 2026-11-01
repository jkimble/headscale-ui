<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia;

test('the status and settings are not shared with guests', function () {
    $this->get(route('login'))->assertInertia(fn (AssertableInertia $page) => $page
        ->missing('headscaleStatus')
        ->missing('headscale'));
});

test('the status loads after the page rather than blocking it', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('headscaleStatus')
            ->where('headscale.usesFakeData', true)
            ->where('headscale.pollMs', 8000)
            ->loadDeferredProps('headscale', fn (AssertableInertia $reload) => $reload
                ->where('headscaleStatus.state', 'healthy')));
});

test('the status reflects what headscale reports', function (array $response, int $httpStatus, string $state, string $message) {
    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/api/v1/health' => Http::response($response, $httpStatus)]);

    $this->actingAs(User::factory()->create())
        ->get(route('profile.edit'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('headscale.usesFakeData', false)
            ->loadDeferredProps('headscale', fn (AssertableInertia $reload) => $reload
                ->where('headscaleStatus.state', $state)
                ->where('headscaleStatus.message', $message)));
})->with([
    'healthy' => [['databaseConnectivity' => true], 200, 'healthy', 'Headscale is responding and can reach its database.'],
    'database down' => [['databaseConnectivity' => false], 200, 'degraded', 'Headscale is responding but cannot reach its database.'],
    'rejected api key' => [[], 401, 'unreachable', 'Headscale rejected the API key. Check HEADSCALE_API_KEY.'],
]);

test('an unreachable server is reported rather than failing the page', function () {
    Sleep::fake();
    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/api/v1/health' => Http::failedConnection()]);

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->loadDeferredProps('headscale', fn (AssertableInertia $reload) => $reload
                ->where('headscaleStatus.state', 'unreachable')
                ->where('headscaleStatus.message', 'Headscale is unavailable right now.')));
});

test('the dashboard lists nodes from the server', function () {
    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/api/v1/node' => Http::response(['nodes' => [nodePayload(['givenName' => 'nas'])]])]);

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dashboard')
            ->missing('nodes')
            ->loadDeferredProps('default', fn (AssertableInertia $reload) => $reload
                ->has('nodes', 1)
                ->where('nodes.0.id', '7')
                ->where('nodes.0.givenName', 'nas')
                ->where('nodes.0.user.name', 'alice')));
});

test('a node list failure is rescued instead of failing the page', function () {
    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/api/v1/node' => Http::response(['code' => 7, 'message' => 'denied'], 403)]);

    $this->actingAs(User::factory()->create())
        ->withHeaders(partialReloadHeaders('dashboard', 'nodes'))
        ->get(route('dashboard'))
        ->assertOk()
        ->assertJsonPath('rescuedProps', ['nodes'])
        ->assertJsonMissingPath('props.nodes');
});
