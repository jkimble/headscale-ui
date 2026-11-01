<?php

use App\Enums\ActivityAction;
use App\Enums\ActivityResult;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

const AUTH_ID = 'hskey-authreq-abcdefghijkl_mnopqrs-uvw';

beforeEach(function () {
    $this->admin = User::factory()->create();
});

test('guests cannot register devices', function (string $method, string $uri) {
    $this->call($method, $uri)->assertRedirect(route('login'));
})->with([
    'page' => ['GET', '/register-device'],
    'register' => ['POST', '/register-device'],
    'approve' => ['POST', '/register-device/approve'],
    'reject' => ['POST', '/register-device/reject'],
]);

test('the page lists users to give the device to', function () {
    $this->actingAs($this->admin)
        ->get(route('register-device.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('register-device/index')
            ->missing('users')
            ->loadDeferredProps('default', fn (AssertableInertia $reload) => $reload->has('users', 4)));
});

test('the auth ID is found in whatever was pasted', function (string $pasted) {
    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/api/v1/auth/register' => Http::response(['node' => nodePayload()])]);

    $this->actingAs($this->admin)
        ->from(route('register-device.index'))
        ->post(route('register-device.store'), ['authId' => $pasted, 'user' => 'alice'])
        ->assertSessionHasNoErrors();

    Http::assertSent(fn (Request $request): bool => $request['authId'] === AUTH_ID && $request['user'] === 'alice');
})->with([
    'the id' => [AUTH_ID],
    'with spaces' => ['  '.AUTH_ID.'  '],
    'the link' => ['https://headscale.example.com/register/'.AUTH_ID],
    'the command' => ['headscale auth register --user alice --auth-id '.AUTH_ID],
]);

test('anything else is refused before it reaches headscale', function (string $pasted) {
    Http::fake();

    $this->actingAs($this->admin)
        ->from(route('register-device.index'))
        ->post(route('register-device.store'), ['authId' => $pasted, 'user' => 'alice'])
        ->assertSessionHasErrors('authId');

    Http::assertNothingSent();
})->with([
    'a node key' => ['nodekey:abcdef'],
    'too short' => ['hskey-authreq-abc'],
]);

test('a user is required', function () {
    $this->actingAs($this->admin)
        ->from(route('register-device.index'))
        ->post(route('register-device.store'), ['authId' => AUTH_ID])
        ->assertSessionHasErrors('user');
});

test('a refusal from headscale is shown beside the auth ID and logged', function () {
    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/api/v1/auth/register' => Http::response(['code' => 2, 'message' => 'no pending registration'], 500)]);

    $this->actingAs($this->admin)
        ->from(route('register-device.index'))
        ->post(route('register-device.store'), ['authId' => AUTH_ID, 'user' => 'alice'])
        ->assertSessionHasErrors(['authId' => 'No pending registration']);

    $entry = Activity::query()->sole();

    expect($entry->action)->toBe(ActivityAction::DeviceRegistered)
        ->and($entry->result)->toBe(ActivityResult::Failed)
        ->and($entry->message)->toBe('No pending registration');
});

test('a request can be approved or rejected', function (string $routeName, string $path) {
    useHeadscaleHttpDriver();

    Http::fake(["headscale.test/api/v1/{$path}" => Http::response([])]);

    $this->actingAs($this->admin)
        ->from(route('register-device.index'))
        ->post(route($routeName), ['authId' => 'https://headscale.example.com/auth/'.AUTH_ID])
        ->assertSessionHasNoErrors();

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), $path) && $request['authId'] === AUTH_ID);
})->with([
    'approve' => ['register-device.approve', 'auth/approve'],
    'reject' => ['register-device.reject', 'auth/reject'],
]);

test('the auth ID is never written to the activity log', function () {
    $this->actingAs($this->admin)
        ->from(route('register-device.index'))
        ->post(route('register-device.store'), ['authId' => AUTH_ID, 'user' => 'alice']);

    expect(Activity::query()->sole()->toJson())->not->toContain('authreq');
});
