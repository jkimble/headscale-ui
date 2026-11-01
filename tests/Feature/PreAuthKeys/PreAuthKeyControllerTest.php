<?php

use App\Enums\KeyExpiryPreset;
use App\Models\User;
use App\Services\Headscale\Enrollment;
use App\Services\Headscale\FakeHeadscaleClient;
use App\Services\Headscale\HttpHeadscaleClient;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->headscale = new FakeHeadscaleClient;
});

/**
 * Build a valid request to create a key.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function keyPayload(array $overrides = []): array
{
    return [
        'userId' => '1',
        'reusable' => false,
        'ephemeral' => false,
        'expiry' => '1d',
        'customExpiry' => null,
        'aclTags' => [],
        ...$overrides,
    ];
}

test('guests cannot reach any key page', function (string $method, string $uri) {
    $this->call($method, $uri)->assertRedirect(route('login'));
})->with([
    'index' => ['GET', '/pre-auth-keys'],
    'store' => ['POST', '/pre-auth-keys'],
    'expire' => ['POST', '/pre-auth-keys/1/expire'],
    'delete' => ['DELETE', '/pre-auth-keys/1'],
]);

test('the index defers its keys, users and tag catalog', function () {
    $this->actingAs($this->admin)
        ->get(route('pre-auth-keys.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('pre-auth-keys/index')
            ->missing('preAuthKeys')
            ->loadDeferredProps('default', fn (AssertableInertia $reload) => $reload
                ->has('preAuthKeys', 3)
                ->where('preAuthKeys.0.isMasked', true)
                ->where('preAuthKeys.2.expiryStatus', 'expired'))
            ->loadDeferredProps('form', fn (AssertableInertia $reload) => $reload
                ->has('users', 4)
                ->has('tagCatalog.tags', 3)));
});

test('creating a key flashes its secret, command and qr code', function () {
    config(['headscale.url' => 'https://headscale.example.com']);

    $response = $this->actingAs($this->admin)
        ->from(route('pre-auth-keys.index'))
        ->post(route('pre-auth-keys.store'), keyPayload(['reusable' => true]));

    $response->assertRedirect(route('pre-auth-keys.index'))->assertSessionHasNoErrors();

    $enrollment = session()->get(SessionKey::FLASH_DATA)['enrollment'];

    expect($enrollment['key'])->toStartWith('hskey-auth-')->not->toEndWith('***')
        ->and($enrollment['command'])->toBe("tailscale up --login-server https://headscale.example.com --authkey {$enrollment['key']}")
        ->and($enrollment['qrCodeSvg'])->toStartWith('<svg');
});

test('the secret is shown on the next page and then gone', function () {
    $this->actingAs($this->admin)
        ->from(route('pre-auth-keys.index'))
        ->post(route('pre-auth-keys.store'), keyPayload());

    $secret = session()->get(SessionKey::FLASH_DATA)['enrollment']['key'];

    $this->get(route('pre-auth-keys.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->hasFlash('enrollment.key', $secret))
        ->assertSee($secret, escape: false);

    $this->get(route('pre-auth-keys.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->missingFlash('enrollment'))
        ->assertDontSee($secret, escape: false);
});

test('a secret never reaches the list of keys', function () {
    $this->actingAs($this->admin)
        ->from(route('pre-auth-keys.index'))
        ->post(route('pre-auth-keys.store'), keyPayload());

    $secret = session()->get(SessionKey::FLASH_DATA)['enrollment']['key'];

    expect(collect($this->headscale->listPreAuthKeys())->last()->key)->toEndWith('***')
        ->and(json_encode($this->headscale->listPreAuthKeys()))->not->toContain($secret);
});

test('the options reach headscale', function () {
    $this->actingAs($this->admin)->post(route('pre-auth-keys.store'), keyPayload([
        'reusable' => true,
        'ephemeral' => true,
        'aclTags' => ['tag:server'],
    ]))->assertSessionHasNoErrors();

    $key = collect($this->headscale->listPreAuthKeys())->last();

    expect($key->reusable)->toBeTrue()
        ->and($key->ephemeral)->toBeTrue()
        ->and($key->aclTags)->toBe(['tag:server'])
        ->and($key->user->id)->toBe('1');
});

test('each preset sets the right expiry', function (string $preset, string $expected) {
    $this->travelTo('2026-06-01 12:00:00');

    expect(KeyExpiryPreset::from($preset)->expiresAt()->toDateTimeString())->toBe($expected);
})->with([
    ['1h', '2026-06-01 13:00:00'],
    ['1d', '2026-06-02 12:00:00'],
    ['7d', '2026-06-08 12:00:00'],
    ['30d', '2026-07-01 12:00:00'],
    ['90d', '2026-08-30 12:00:00'],
    ['never', '2126-06-01 12:00:00'],
]);

test('a custom expiry uses the given date', function () {
    $date = CarbonImmutable::parse('2030-01-02 03:04:05');

    expect(KeyExpiryPreset::Custom->expiresAt($date)->toDateTimeString())->toBe('2030-01-02 03:04:05');
});

test('never always sends a date, because a missing one makes a dead key', function () {
    useHeadscaleHttpDriver();

    Http::fake([
        'headscale.test/api/v1/policy' => Http::response(['policy' => '{}']),
        'headscale.test/api/v1/preauthkey' => Http::response(['preAuthKey' => ['id' => '1', 'key' => 'hskey-auth-abc-secret']]),
    ]);

    $this->actingAs($this->admin)->post(route('pre-auth-keys.store'), keyPayload(['expiry' => 'never']));

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && str_ends_with($request->url(), '/preauthkey')
        && str_starts_with((string) ($request->data()['expiration'] ?? ''), (string) now()->addYears(100)->year));
});

test('a custom expiry must be in the future', function (array $payload) {
    $this->actingAs($this->admin)
        ->post(route('pre-auth-keys.store'), keyPayload(['expiry' => 'custom', ...$payload]))
        ->assertSessionHasErrors('customExpiry');
})->with(['missing' => [[]], 'in the past' => [['customExpiry' => '2020-01-01']]]);

test('a key needs a user or tags', function () {
    $this->actingAs($this->admin)
        ->post(route('pre-auth-keys.store'), keyPayload(['userId' => null]))
        ->assertSessionHasErrors(['userId' => 'Choose a user, or add ACL tags for a key that no user owns.']);
});

test('a tagged key can have no user', function () {
    $this->actingAs($this->admin)
        ->post(route('pre-auth-keys.store'), keyPayload(['userId' => null, 'aclTags' => ['tag:server']]))
        ->assertSessionHasNoErrors();

    $key = collect($this->headscale->listPreAuthKeys())->last();

    expect($key->user)->toBeNull()
        ->and($key->aclTags)->toBe(['tag:server']);
});

test('acl tags must be well formed and declared in the policy', function (string $tag, string $field) {
    $this->actingAs($this->admin)
        ->post(route('pre-auth-keys.store'), keyPayload(['aclTags' => [$tag]]))
        ->assertSessionHasErrors($field);
})->with([
    'no prefix' => ['server', 'aclTags.0'],
    'undeclared' => ['tag:unknown', 'aclTags'],
]);

test('a key for a missing user shows the reason on the user field', function () {
    $this->actingAs($this->admin)
        ->post(route('pre-auth-keys.store'), keyPayload(['userId' => '999']))
        ->assertSessionHasErrors(['userId' => 'That item no longer exists on headscale.']);
});

test('keys can be expired and deleted', function () {
    $this->actingAs($this->admin)->post(route('pre-auth-keys.expire', '2'))->assertSessionHasNoErrors();

    expect(collect($this->headscale->listPreAuthKeys())->firstWhere('id', '2')->expiryStatus->value)->toBe('expired');

    $this->actingAs($this->admin)->delete(route('pre-auth-keys.destroy', '2'))->assertSessionHasNoErrors();

    expect(collect($this->headscale->listPreAuthKeys())->pluck('id'))->not->toContain('2');
});

test('the http driver leaves the user out of a key that has none', function () {
    Http::fake(['headscale.test/api/v1/preauthkey' => Http::response(['preAuthKey' => ['id' => '1', 'key' => 'k']])]);

    (new HttpHeadscaleClient('https://headscale.test', 'test-api-key'))->createPreAuthKey(null, aclTags: ['tag:a']);

    Http::assertSent(fn (Request $request): bool => ! array_key_exists('user', $request->data())
        && $request->data()['aclTags'] === ['tag:a']);
});

test('the qr code encodes the enrollment command', function () {
    $enrollment = app(Enrollment::class)->forKey('hskey-auth-abc-secret');

    expect($enrollment->qrCodeSvg)->toContain('<svg')->toContain('</svg>')
        ->and($enrollment->qrCodeSvg)->not->toContain('<?xml');
});
