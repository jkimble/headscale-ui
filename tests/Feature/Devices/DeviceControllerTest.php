<?php

use App\Models\User;
use App\Services\Headscale\FakeHeadscaleClient;
use App\Services\Headscale\HeadscaleClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->headscale = new FakeHeadscaleClient;
});

/**
 * Act as an admin who has already confirmed their password.
 */
function withConfirmedPassword(): array
{
    return ['auth.password_confirmed_at' => time()];
}

test('guests cannot reach any device page', function (string $method, string $uri) {
    $this->call($method, $uri)->assertRedirect(route('login'));
})->with([
    'index' => ['GET', '/devices'],
    'show' => ['GET', '/devices/1'],
    'rename' => ['POST', '/devices/1/rename'],
    'tags' => ['POST', '/devices/1/tags'],
    'routes' => ['POST', '/devices/1/routes'],
    'expire' => ['POST', '/devices/1/expire'],
    'delete' => ['DELETE', '/devices/1'],
    'bulk tags' => ['POST', '/devices/bulk/tags'],
    'bulk expire' => ['POST', '/devices/bulk/expire'],
    'bulk delete' => ['DELETE', '/devices/bulk'],
]);

test('the index defers its nodes and tag catalog', function () {
    $this->actingAs($this->admin)
        ->get(route('devices.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('devices/index')
            ->missing('nodes')
            ->loadDeferredProps('default', fn (AssertableInertia $reload) => $reload
                ->has('nodes', 9)
                ->where('nodes.0.givenName', 'homelab-gateway')
                ->where('nodes.0.isExitNode', true))
            ->loadDeferredProps('tags', fn (AssertableInertia $reload) => $reload
                ->where('tagCatalog.policyReadable', true)
                ->has('tagCatalog.tags', 3)));
});

test('a polled node list failure keeps the page and leaves the last list in place', function () {
    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/api/v1/node' => Http::response(['code' => 7, 'message' => 'denied'], 403)]);

    $this->actingAs($this->admin)
        ->withHeaders(partialReloadHeaders('devices/index', 'nodes'))
        ->get(route('devices.index'))
        ->assertOk()
        ->assertJsonPath('rescuedProps', ['nodes']);
});

test('the show page returns the node', function () {
    $this->actingAs($this->admin)
        ->get(route('devices.show', '3'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('devices/show')
            ->where('node.id', '3')
            ->where('node.pendingRoutes', ['10.20.1.0/24']));
});

test('non-numeric ids do not match the device route', function () {
    $this->actingAs($this->admin)->get('/devices/abc')->assertNotFound();
});

test('a device headscale does not have shows a not found page', function () {
    $this->actingAs($this->admin)
        ->get(route('devices.show', '999'))
        ->assertNotFound()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('errors/headscale')
            ->where('message', 'That item no longer exists on headscale.'));
});

test('an unreachable server shows an unavailable page instead of a crash', function () {
    Sleep::fake();
    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/api/v1/node/1' => Http::failedConnection()]);

    $this->actingAs($this->admin)
        ->get(route('devices.show', '1'))
        ->assertServiceUnavailable()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('errors/headscale')
            ->where('title', 'Headscale is unavailable'));
});

test('a device can be renamed', function () {
    $this->actingAs($this->admin)
        ->from(route('devices.show', '2'))
        ->post(route('devices.rename', '2'), ['name' => 'storage'])
        ->assertRedirect(route('devices.show', '2'))
        ->assertSessionHasNoErrors();

    expect($this->headscale->getNode('2')->givenName)->toBe('storage');
});

test('device names must be valid hostnames', function (string $name) {
    $this->actingAs($this->admin)
        ->post(route('devices.rename', '2'), ['name' => $name])
        ->assertSessionHasErrors('name');

    expect($this->headscale->getNode('2')->givenName)->toBe('nas');
})->with(['spaces' => 'my nas', 'uppercase' => 'NAS', 'leading hyphen' => '-nas', 'too long' => str_repeat('a', 64)]);

test('tags are replaced as a complete list', function () {
    $this->actingAs($this->admin)
        ->post(route('devices.tags', '2'), ['tags' => ['tag:media']])
        ->assertSessionHasNoErrors();

    expect($this->headscale->getNode('2')->tags)->toBe(['tag:media']);
});

test('all tags can be removed', function () {
    $this->actingAs($this->admin)
        ->post(route('devices.tags', '2'), ['tags' => []])
        ->assertSessionHasNoErrors();

    expect($this->headscale->getNode('2')->tags)->toBe([]);
});

test('tags must use the tag prefix', function () {
    $this->actingAs($this->admin)
        ->post(route('devices.tags', '2'), ['tags' => ['media']])
        ->assertSessionHasErrors(['tags.0' => 'Tags must start with tag: and contain no spaces.']);
});

test('tags must be declared in the policy', function () {
    $this->actingAs($this->admin)
        ->post(route('devices.tags', '2'), ['tags' => ['tag:unknown']])
        ->assertSessionHasErrors(['tags' => 'tag:unknown is not declared in tagOwners in the policy.']);

    expect($this->headscale->getNode('2')->tags)->toBe(['tag:server', 'tag:media']);
});

test('with no readable policy headscale decides, and its refusal shows on the field', function () {
    useHeadscaleHttpDriver();

    Http::fake([
        'headscale.test/api/v1/policy' => Http::response(headscaleFixture('policy-unreadable-error'), 500),
        'headscale.test/api/v1/node/2/tags' => Http::response(['code' => 3, 'message' => 'requested tags are invalid'], 400),
    ]);

    $this->actingAs($this->admin)
        ->post(route('devices.tags', '2'), ['tags' => ['tag:web']])
        ->assertSessionHasErrors(['tags' => 'Requested tags are invalid']);
});

test('approved routes are replaced as a complete list', function () {
    $this->actingAs($this->admin)
        ->post(route('devices.routes', '3'), ['routes' => ['10.20.0.0/24', '10.20.1.0/24']])
        ->assertSessionHasNoErrors();

    expect($this->headscale->getNode('3')->pendingRoutes)->toBe([]);
});

test('routes must be valid cidr prefixes', function () {
    $this->actingAs($this->admin)
        ->post(route('devices.routes', '3'), ['routes' => ['10.20.0.0']])
        ->assertSessionHasErrors('routes.0');
});

test('expiring a device requires password confirmation and returns to the device page', function () {
    $this->actingAs($this->admin)
        ->from(route('devices.show', '4'))
        ->post(route('devices.expire', '4'), ['action' => 'log-out-now'])
        ->assertRedirect(route('password.confirm'));

    expect(session('url.intended'))->toBe(route('devices.show', '4'))
        ->and($this->headscale->getNode('4')->expiryStatus->value)->toBe('active');
});

test('deleting a device requires password confirmation', function () {
    $this->actingAs($this->admin)
        ->delete(route('devices.destroy', '4'), ['confirmation' => 'alice-macbook'])
        ->assertRedirect(route('password.confirm'));

    expect($this->headscale->getNode('4')->id)->toBe('4');
});

test('a device can be logged out, given a date, or set never to expire', function () {
    $this->actingAs($this->admin)->withSession(withConfirmedPassword());

    $this->post(route('devices.expire', '4'), ['action' => 'log-out-now'])->assertSessionHasNoErrors();
    expect($this->headscale->getNode('4')->expiryStatus->value)->toBe('expired');

    $this->post(route('devices.expire', '4'), ['action' => 'set-date', 'expiry' => now()->addDays(30)->toIso8601String()])->assertSessionHasNoErrors();
    expect($this->headscale->getNode('4')->expiryStatus->value)->toBe('active');

    $this->post(route('devices.expire', '4'), ['action' => 'disable'])->assertSessionHasNoErrors();
    expect($this->headscale->getNode('4')->expiry)->toBeNull();
});

test('a set expiry date must be in the future', function (array $payload) {
    $this->actingAs($this->admin)
        ->withSession(withConfirmedPassword())
        ->post(route('devices.expire', '4'), ['action' => 'set-date', ...$payload])
        ->assertSessionHasErrors('expiry');
})->with(['missing' => [[]], 'in the past' => [['expiry' => '2020-01-01']]]);

test('deleting a device needs its exact name typed', function () {
    $this->actingAs($this->admin)
        ->withSession(withConfirmedPassword())
        ->delete(route('devices.destroy', '4'), ['confirmation' => 'wrong-name'])
        ->assertSessionHasErrors(['confirmation' => 'Type alice-macbook to confirm.']);

    expect($this->headscale->getNode('4')->id)->toBe('4');
});

test('a device can be deleted', function () {
    $this->actingAs($this->admin)
        ->withSession(withConfirmedPassword())
        ->delete(route('devices.destroy', '4'), ['confirmation' => 'alice-macbook'])
        ->assertRedirect(route('devices.index'));

    expect(collect($this->headscale->listNodes())->pluck('id'))->not->toContain('4');
});

test('a mutation headscale refuses returns an error toast, not a crash', function () {
    $this->actingAs($this->admin)
        ->withSession(withConfirmedPassword())
        ->from(route('devices.index'))
        ->post(route('devices.expire', '999'), ['action' => 'log-out-now'])
        ->assertRedirect(route('devices.index'));
});

test('the client is resolved through the container, so the driver setting applies', function () {
    expect(app(HeadscaleClient::class))->toBeInstanceOf(FakeHeadscaleClient::class);
});
