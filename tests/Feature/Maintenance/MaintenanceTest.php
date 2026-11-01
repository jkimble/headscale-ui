<?php

use App\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->admin = User::factory()->create();
});

test('guests cannot reach maintenance', function (string $method, string $uri) {
    $this->call($method, $uri)->assertRedirect(route('login'));
})->with([
    'page' => ['GET', '/maintenance'],
    'backfill' => ['POST', '/maintenance/backfill'],
    'seed' => ['POST', '/maintenance/seed'],
]);

test('the page reports health and how many devices have each address family', function () {
    $this->actingAs($this->admin)
        ->get(route('maintenance.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('maintenance/index')
            ->missing('status')
            ->loadDeferredProps('server', fn (AssertableInertia $reload) => $reload
                ->where('status.state', 'healthy')
                ->where('addressCoverage.devices', 9)));
});

test('a backfill needs a recently confirmed password', function () {
    useHeadscaleHttpDriver();

    Http::fake();

    $this->actingAs($this->admin)
        ->post(route('maintenance.backfill'))
        ->assertRedirect(route('password.confirm'));

    Http::assertNothingSent();
});

test('a backfill confirms with headscale and shows what changed', function () {
    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/api/v1/node/backfillips*' => Http::response([
        'changes' => ['assigned IPv6 "fd7a::1" to Node(1) "nas"'],
    ])]);

    $this->actingAs($this->admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->from(route('maintenance.index'))
        ->post(route('maintenance.backfill'))
        ->assertRedirect(route('maintenance.index'))
        ->assertInertiaFlash('backfillChanges', ['assigned IPv6 "fd7a::1" to Node(1) "nas"']);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), 'confirmed=true'));

    expect(Activity::query()->sole()->summary)->toBe('1 change');
});

test('demo data is refused outside local development', function () {
    $this->actingAs($this->admin)->post(route('maintenance.seed'))->assertNotFound();
});

test('demo data never reaches a real server, even in local development', function () {
    useHeadscaleHttpDriver();
    app()->detectEnvironment(fn (): string => 'local');
    $this->withoutMiddleware(PreventRequestForgery::class);

    Http::fake();

    $this->actingAs($this->admin)->post(route('maintenance.seed'))->assertNotFound();

    Http::assertNothingSent();
});

test('demo data is offered and added on the fake driver in local development', function () {
    app()->detectEnvironment(fn (): string => 'local');
    $this->withoutMiddleware(PreventRequestForgery::class);

    $this->actingAs($this->admin)
        ->get(route('maintenance.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('canSeedDemoData', true));

    $this->from(route('maintenance.index'))
        ->post(route('maintenance.seed'))
        ->assertRedirect(route('maintenance.index'));

    $this->withHeaders(partialReloadHeaders('maintenance/index', 'addressCoverage'))
        ->get(route('maintenance.index'))
        ->assertJsonPath('props.addressCoverage.devices', 12);
});
