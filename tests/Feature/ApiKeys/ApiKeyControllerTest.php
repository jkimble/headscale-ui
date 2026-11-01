<?php

use App\Enums\ActivityAction;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

const IN_USE_PREFIX = 'hskey-api-inuseinuse12-***';

const OTHER_PREFIX = 'hskey-api-otherother12-***';

beforeEach(function () {
    $this->admin = User::factory()->create();
});

/**
 * Fake a server with the key this app runs on and one other key.
 */
function fakeApiKeys(): void
{
    useHeadscaleHttpDriver();

    config(['headscale.key' => 'hskey-api-inuseinuse12-'.str_repeat('s', 64)]);

    Http::fake([
        'headscale.test/api/v1/apikey/expire' => Http::response([]),
        'headscale.test/api/v1/apikey/*' => Http::response([]),
        'headscale.test/api/v1/apikey' => Http::response(['apiKeys' => [
            ['id' => '1', 'prefix' => IN_USE_PREFIX],
            ['id' => '2', 'prefix' => OTHER_PREFIX],
        ]]),
    ]);
}

function confirmedAdmin(): mixed
{
    return test()->actingAs(test()->admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->from(route('api-keys.index'));
}

test('guests cannot reach api keys', function (string $method, string $uri) {
    $this->call($method, $uri)->assertRedirect(route('login'));
})->with([
    'index' => ['GET', '/api-keys'],
    'store' => ['POST', '/api-keys'],
    'expire' => ['POST', '/api-keys/1/expire'],
    'delete' => ['DELETE', '/api-keys/1'],
]);

test('the page lists keys and names the one in use by its prefix alone', function () {
    fakeApiKeys();

    $this->actingAs($this->admin)
        ->get(route('api-keys.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('api-keys/index')
            ->missing('apiKeys')
            ->where('inUsePrefix', IN_USE_PREFIX)
            ->loadDeferredProps('default', fn (AssertableInertia $reload) => $reload->has('apiKeys', 2)))
        ->assertDontSee(str_repeat('s', 64));
});

test('every change needs a recently confirmed password', function (string $method, string $routeName, array $parameters) {
    fakeApiKeys();

    $this->actingAs($this->admin)
        ->call($method, route($routeName, $parameters), ['expiry' => '1d'])
        ->assertRedirect(route('password.confirm'));

    Http::assertNothingSent();
})->with([
    'create' => ['POST', 'api-keys.store', []],
    'expire' => ['POST', 'api-keys.expire', ['apiKey' => '2']],
    'delete' => ['DELETE', 'api-keys.destroy', ['apiKey' => '2']],
]);

test('creating a key always sends a date and flashes the secret once', function () {
    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/api/v1/apikey' => Http::response(['apiKey' => 'hskey-api-newnewnewnew-the-secret'])]);

    $this->freezeTime();

    confirmedAdmin()
        ->post(route('api-keys.store'), ['expiry' => '30d'])
        ->assertRedirect(route('api-keys.index'))
        ->assertInertiaFlash('createdApiKey', 'hskey-api-newnewnewnew-the-secret');

    Http::assertSent(fn (Request $request): bool => $request['expiration'] === now()->addDays(30)->toIso8601ZuluString());

    expect(Activity::query()->sole()->toJson())->not->toContain('the-secret');
});

test('a custom expiry must be in the future', function () {
    confirmedAdmin()
        ->post(route('api-keys.store'), ['expiry' => 'custom', 'customExpiry' => now()->subDay()->toIso8601String()])
        ->assertSessionHasErrors('customExpiry');
});

test('expiring a key sends only its id, because headscale refuses both', function () {
    fakeApiKeys();

    confirmedAdmin()->post(route('api-keys.expire', '2'))->assertSessionHasNoErrors();

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), 'apikey/expire')
        && $request['id'] === '2'
        && ! isset($request['prefix']));

    expect(Activity::query()->sole()->action)->toBe(ActivityAction::ApiKeyExpired);
});

test('deleting a key sends only its prefix, because headscale refuses both', function () {
    fakeApiKeys();

    confirmedAdmin()->delete(route('api-keys.destroy', '2'))->assertSessionHasNoErrors();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE'
        && str_ends_with($request->url(), 'apikey/hskey-api-otherother12'));
});

test('the key this app runs on can not be expired or deleted', function (string $method, string $routeName) {
    fakeApiKeys();

    confirmedAdmin()
        ->call($method, route($routeName, '1'))
        ->assertSessionHasErrors('apiKey');

    Http::assertNotSent(fn (Request $request): bool => $request->method() !== 'GET');
    expect(Activity::query()->count())->toBe(0);
})->with([
    'expire' => ['POST', 'api-keys.expire'],
    'delete' => ['DELETE', 'api-keys.destroy'],
]);

test('a key that no longer exists is not found', function () {
    fakeApiKeys();

    confirmedAdmin()->delete(route('api-keys.destroy', '99'))->assertNotFound();
});

test('a legacy key is recognised by its shorter prefix', function () {
    useHeadscaleHttpDriver();

    config(['headscale.key' => 'abcdefg.'.str_repeat('s', 32)]);

    Http::fake(['headscale.test/api/v1/apikey' => Http::response(['apiKeys' => [['id' => '1', 'prefix' => 'abcdefg***']]])]);

    confirmedAdmin()->delete(route('api-keys.destroy', '1'))->assertSessionHasErrors('apiKey');
});
