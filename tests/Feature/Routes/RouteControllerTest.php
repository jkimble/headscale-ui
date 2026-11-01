<?php

use App\Enums\BulkNodeAction;
use App\Enums\BulkOperationStatus;
use App\Jobs\RunBulkNodeOperation;
use App\Models\User;
use App\Services\ActivityLog;
use App\Services\Headscale\BulkOperationStore;
use App\Services\Headscale\FakeHeadscaleClient;
use App\Services\Headscale\HeadscaleClient;
use App\Services\Headscale\HttpHeadscaleClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->headscale = new FakeHeadscaleClient;
});

test('guests cannot reach any route page', function (string $method, string $uri) {
    $this->call($method, $uri)->assertRedirect(route('login'));
})->with([
    'index' => ['GET', '/routes'],
    'approve' => ['POST', '/routes/approve'],
    'approve many' => ['POST', '/routes/approve-many'],
    'revoke' => ['POST', '/routes/revoke'],
    'exit node' => ['POST', '/routes/exit-nodes/1'],
]);

test('the index defers the overview', function () {
    $this->actingAs($this->admin)
        ->get(route('routes.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('routes/index')
            ->missing('overview')
            ->loadDeferredProps('default', fn (AssertableInertia $reload) => $reload
                ->has('overview.pending', 1)
                ->where('overview.pending.0.route', '10.20.1.0/24')
                ->where('overview.pending.0.nodeName', 'office-router')
                ->has('overview.exitNodes', 2)));
});

test('a failed refresh keeps the page working', function () {
    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/api/v1/node' => Http::response(['code' => 7, 'message' => 'denied'], 403)]);

    $this->actingAs($this->admin)
        ->withHeaders(partialReloadHeaders('routes/index', 'overview'))
        ->get(route('routes.index'))
        ->assertOk()
        ->assertJsonPath('rescuedProps', ['overview']);
});

test('the server has no routes to show on an empty tailnet', function () {
    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/api/v1/node' => Http::response(headscaleFixture('nodes'))]);

    $this->actingAs($this->admin)
        ->get(route('routes.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->loadDeferredProps('default', fn (AssertableInertia $reload) => $reload
                ->has('overview.pending', 0)
                ->has('overview.approved', 0)
                ->has('overview.exitNodes', 0)));
});

test('a route can be approved', function () {
    $this->actingAs($this->admin)
        ->from(route('routes.index'))
        ->post(route('routes.approve'), ['nodeId' => '3', 'route' => '10.20.1.0/24'])
        ->assertRedirect(route('routes.index'))
        ->assertSessionHasNoErrors();

    expect($this->headscale->getNode('3')->approvedRoutes)->toBe(['10.20.0.0/24', '10.20.1.0/24'])
        ->and($this->headscale->getNode('3')->pendingRoutes)->toBe([]);
});

test('approving keeps routes approved elsewhere since the page loaded', function () {
    useHeadscaleHttpDriver();

    Http::fake([
        'headscale.test/api/v1/node/7' => Http::response(['node' => nodePayload(['approvedRoutes' => ['10.0.0.0/24']])]),
        'headscale.test/api/v1/node/7/approve_routes' => Http::response(['node' => nodePayload()]),
    ]);

    $this->actingAs($this->admin)->post(route('routes.approve'), ['nodeId' => '7', 'route' => '10.0.1.0/24']);

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/approve_routes')
        && $request->data() === ['routes' => ['10.0.0.0/24', '10.0.1.0/24']]);
});

test('a route can be revoked, leaving the others approved', function () {
    $this->actingAs($this->admin)->post(route('routes.approve'), ['nodeId' => '3', 'route' => '10.20.1.0/24']);

    $this->actingAs($this->admin)
        ->post(route('routes.revoke'), ['nodeId' => '3', 'route' => '10.20.0.0/24'])
        ->assertSessionHasNoErrors();

    expect($this->headscale->getNode('3')->approvedRoutes)->toBe(['10.20.1.0/24']);
});

test('route changes are validated', function (array $payload, string $field) {
    $this->actingAs($this->admin)
        ->post(route('routes.approve'), $payload)
        ->assertSessionHasErrors($field);
})->with([
    'bad route' => [['nodeId' => '3', 'route' => '10.0.0.0'], 'route'],
    'missing route' => [['nodeId' => '3'], 'route'],
    'bad node id' => [['nodeId' => 'abc', 'route' => '10.0.0.0/24'], 'nodeId'],
]);

test('a device that no longer exists gives an error toast, not a crash', function () {
    $this->actingAs($this->admin)
        ->from(route('routes.index'))
        ->post(route('routes.approve'), ['nodeId' => '999', 'route' => '10.0.0.0/24'])
        ->assertRedirect(route('routes.index'));
});

test('turning an exit node on approves both default routes and keeps its subnet routes', function () {
    $this->headscale->debugCreateNode('alice', 'nodekey:abc', 'mixed', ['0.0.0.0/0', '::/0', '10.5.0.0/24']);

    $node = collect($this->headscale->listNodes())->firstWhere('givenName', 'mixed');
    $this->headscale->setApprovedRoutes($node->id, ['10.5.0.0/24']);

    $this->actingAs($this->admin)
        ->post(route('routes.exit-node', $node->id), ['enabled' => true])
        ->assertSessionHasNoErrors();

    expect($this->headscale->getNode($node->id)->approvedRoutes)->toBe(['10.5.0.0/24', '0.0.0.0/0', '::/0']);
});

test('turning an exit node off removes only the default routes', function () {
    $this->actingAs($this->admin)
        ->post(route('routes.exit-node', '1'), ['enabled' => false])
        ->assertSessionHasNoErrors();

    expect($this->headscale->getNode('1')->approvedRoutes)->toBe(['10.77.0.0/24']);
});

test('the exit node switch needs a boolean', function () {
    $this->actingAs($this->admin)
        ->post(route('routes.exit-node', '1'), ['enabled' => 'maybe'])
        ->assertSessionHasErrors('enabled');
});

test('bulk approval is queued and grouped by device', function () {
    Queue::fake([RunBulkNodeOperation::class]);

    $response = $this->actingAs($this->admin)->post(route('routes.approve-many'), ['items' => [
        ['nodeId' => '3', 'route' => '10.20.1.0/24'],
        ['nodeId' => '3', 'route' => '10.20.2.0/24'],
        ['nodeId' => '4', 'route' => '10.30.0.0/24'],
    ]]);

    Queue::assertPushed(RunBulkNodeOperation::class, fn (RunBulkNodeOperation $job): bool => $job->action === BulkNodeAction::ApproveRoutes
        && $job->nodeIds === ['3', '4']
        && $job->routesByNode[3] === ['10.20.1.0/24', '10.20.2.0/24']);

    $response->assertRedirectContains('/routes?bulk=');
});

test('bulk approval needs valid items', function (array $items) {
    Queue::fake([RunBulkNodeOperation::class]);

    $this->actingAs($this->admin)
        ->post(route('routes.approve-many'), ['items' => $items])
        ->assertSessionHasErrors();

    Queue::assertNotPushed(RunBulkNodeOperation::class);
})->with([
    'empty' => [[]],
    'bad route' => [[['nodeId' => '3', 'route' => 'nope']]],
]);

test('the bulk job adds to each device\'s current routes and reports partial failure', function () {
    $store = app(BulkOperationStore::class);
    $operation = $store->create(BulkNodeAction::ApproveRoutes, 2);

    (new RunBulkNodeOperation($operation->id, BulkNodeAction::ApproveRoutes, ['3', '999'], routesByNode: [
        3 => ['10.20.1.0/24'],
        999 => ['10.0.0.0/24'],
    ]))->handle(app(HeadscaleClient::class), $store, app(ActivityLog::class));

    $result = $store->find($operation->id);

    expect($this->headscale->getNode('3')->approvedRoutes)->toBe(['10.20.0.0/24', '10.20.1.0/24'])
        ->and($result->status)->toBe(BulkOperationStatus::Finished)
        ->and($result->results[0]->succeeded)->toBeTrue()
        ->and($result->results[1]->succeeded)->toBeFalse()
        ->and($result->results[1]->message)->toBe('This device no longer exists.');
});

test('the http driver sends one complete route list per device', function () {
    Http::fake([
        'headscale.test/api/v1/node/1/approve_routes' => Http::response(['node' => nodePayload()]),
        'headscale.test/api/v1/node/2/approve_routes' => Http::response(['code' => 3, 'message' => 'invalid route'], 400),
    ]);

    $outcomes = (new HttpHeadscaleClient('https://headscale.test', 'test-api-key'))->setApprovedRoutesInBulk([
        '1' => ['10.0.0.0/24'],
        '2' => ['nope'],
    ]);

    expect($outcomes[1])->toBeNull()
        ->and($outcomes[2])->toBe('Invalid route');

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/node/1/approve_routes')
        && $request->data() === ['routes' => ['10.0.0.0/24']]);
});
