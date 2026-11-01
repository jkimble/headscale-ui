<?php

use App\Enums\AttentionKind;
use App\Models\User;
use App\Services\Headscale\TailnetOverview;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

/**
 * Fake a server holding the given records.
 *
 * @param  list<array<string, mixed>>  $nodes
 * @param  list<array<string, mixed>>  $preAuthKeys
 * @param  list<array<string, mixed>>  $apiKeys
 */
function fakeTailnet(array $nodes = [], array $preAuthKeys = [], array $apiKeys = []): void
{
    useHeadscaleHttpDriver();

    Http::fake([
        'headscale.test/api/v1/node' => Http::response(['nodes' => $nodes]),
        'headscale.test/api/v1/user' => Http::response(['users' => [userPayload()]]),
        'headscale.test/api/v1/preauthkey' => Http::response(['preAuthKeys' => $preAuthKeys]),
        'headscale.test/api/v1/apikey' => Http::response(['apiKeys' => $apiKeys]),
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function preAuthKeyPayload(array $overrides = []): array
{
    return [
        'id' => '1',
        'key' => 'hskey-auth-abcdef-***',
        'user' => userPayload(),
        'reusable' => false,
        'used' => false,
        'expiration' => now()->addDays(30)->toIso8601ZuluString(),
        ...$overrides,
    ];
}

test('it counts what is on the tailnet', function () {
    fakeTailnet(
        nodes: [
            nodePayload(['id' => '1', 'online' => true, 'availableRoutes' => ['0.0.0.0/0'], 'approvedRoutes' => ['0.0.0.0/0']]),
            nodePayload(['id' => '2', 'online' => false, 'availableRoutes' => ['10.0.0.0/24', '10.1.0.0/24'], 'approvedRoutes' => []]),
            nodePayload(['id' => '3', 'online' => true]),
        ],
        preAuthKeys: [
            preAuthKeyPayload(['id' => '1']),
            preAuthKeyPayload(['id' => '2', 'used' => true]),
            preAuthKeyPayload(['id' => '3', 'used' => true, 'reusable' => true]),
            preAuthKeyPayload(['id' => '4', 'expiration' => now()->subDay()->toIso8601ZuluString()]),
        ],
        apiKeys: [
            ['id' => '1', 'prefix' => 'hskey-api-aaaaaaaaaaaa-***', 'expiration' => now()->addDays(30)->toIso8601ZuluString()],
            ['id' => '2', 'prefix' => 'hskey-api-bbbbbbbbbbbb-***', 'expiration' => now()->subDay()->toIso8601ZuluString()],
        ],
    );

    $counts = app(TailnetOverview::class)->load()->counts;

    expect($counts->totalNodes)->toBe(3)
        ->and($counts->onlineNodes)->toBe(2)
        ->and($counts->offlineNodes)->toBe(1)
        ->and($counts->exitNodes)->toBe(1)
        ->and($counts->subnetRouters)->toBe(1)
        ->and($counts->users)->toBe(1)
        ->and($counts->activePreAuthKeys)->toBe(2)
        ->and($counts->activeApiKeys)->toBe(1)
        ->and($counts->pendingRoutes)->toBe(2);
});

test('it lists what needs attention, soonest kinds first', function () {
    fakeTailnet(
        nodes: [
            nodePayload(['id' => '1', 'givenName' => 'router', 'availableRoutes' => ['10.0.0.0/24']]),
            nodePayload(['id' => '2', 'givenName' => 'phone', 'expiry' => now()->addDays(2)->toIso8601ZuluString()]),
            nodePayload(['id' => '3', 'givenName' => 'old', 'online' => false, 'lastSeen' => now()->subDays(45)->toIso8601ZuluString()]),
        ],
        preAuthKeys: [preAuthKeyPayload(['expiration' => now()->addDays(3)->toIso8601ZuluString()])],
        apiKeys: [['id' => '1', 'prefix' => 'hskey-api-aaaaaaaaaaaa-***', 'expiration' => now()->addDays(4)->toIso8601ZuluString()]],
    );

    $attention = collect(app(TailnetOverview::class)->load()->attention);

    expect($attention->map->kind->all())->toBe([
        AttentionKind::PendingRoute,
        AttentionKind::ExpiringNode,
        AttentionKind::ExpiringApiKey,
        AttentionKind::ExpiringPreAuthKey,
        AttentionKind::StaleNode,
    ])
        ->and($attention[0]->title)->toBe('router')
        ->and($attention[0]->detail)->toBe('10.0.0.0/24')
        ->and($attention[1]->title)->toBe('phone')
        ->and($attention[4]->title)->toBe('old');
});

test('things that have already expired or are far off need no attention', function () {
    fakeTailnet(
        nodes: [
            nodePayload(['id' => '1', 'expiry' => now()->subDay()->toIso8601ZuluString()]),
            nodePayload(['id' => '2', 'expiry' => now()->addDays(8)->toIso8601ZuluString()]),
        ],
        preAuthKeys: [
            preAuthKeyPayload(['id' => '1', 'expiration' => now()->addDay()->toIso8601ZuluString(), 'used' => true]),
            preAuthKeyPayload(['id' => '2', 'expiration' => now()->subDay()->toIso8601ZuluString()]),
        ],
        apiKeys: [['id' => '1', 'prefix' => 'hskey-api-aaaaaaaaaaaa-***', 'expiration' => now()->subDay()->toIso8601ZuluString()]],
    );

    expect(app(TailnetOverview::class)->load()->attention)->toBe([]);
});

test('an online device is never stale, however old its last seen time', function () {
    fakeTailnet(nodes: [nodePayload(['online' => true, 'lastSeen' => now()->subDays(90)->toIso8601ZuluString()])]);

    expect(app(TailnetOverview::class)->load()->attention)->toBe([]);
});

test('it warns when the key this app runs on is about to expire', function () {
    config(['headscale.key' => 'hskey-api-aaaaaaaaaaaa-'.str_repeat('s', 64)]);

    fakeTailnet(apiKeys: [
        ['id' => '1', 'prefix' => 'hskey-api-aaaaaaaaaaaa-***', 'expiration' => now()->addDays(3)->toIso8601ZuluString()],
    ]);

    expect(app(TailnetOverview::class)->load()->attention[0]->detail)
        ->toBe('This app stops working when this key expires.');
});

test('the look-ahead can be widened', function () {
    fakeTailnet(nodes: [nodePayload(['expiry' => now()->addDays(20)->toIso8601ZuluString()])]);

    expect(app(TailnetOverview::class)->load()->attention)->toBe([])
        ->and(app(TailnetOverview::class)->load(30)->attention)->toHaveCount(1);
});

test('the dashboard defers the overview so the page paints first', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dashboard')
            ->missing('overview')
            ->loadDeferredProps('default', fn (AssertableInertia $reload) => $reload
                ->where('overview.counts.totalNodes', 9)));
});
