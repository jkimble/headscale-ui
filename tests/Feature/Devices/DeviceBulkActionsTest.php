<?php

use App\Data\Headscale\BulkOperationData;
use App\Enums\BulkNodeAction;
use App\Enums\BulkOperationStatus;
use App\Enums\GrpcStatus;
use App\Exceptions\HeadscaleException;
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
    $this->operations = app(BulkOperationStore::class);
});

/**
 * Run an operation synchronously and return its stored result.
 *
 * @param  list<string>  $nodeIds
 */
function runBulkOperation(BulkNodeAction $action, array $nodeIds, ?string $tag = null): BulkOperationData
{
    $store = app(BulkOperationStore::class);
    $operation = $store->create($action, count($nodeIds));

    (new RunBulkNodeOperation($operation->id, $action, $nodeIds, $tag))->handle(app(HeadscaleClient::class), $store, app(ActivityLog::class));

    return $store->find($operation->id);
}

test('a bulk tag change is queued and the table tracks it', function () {
    Queue::fake([RunBulkNodeOperation::class]);

    $response = $this->actingAs($this->admin)
        ->post(route('devices.bulk.tags'), ['action' => 'add-tag', 'tag' => 'tag:server', 'nodeIds' => ['1', '2']]);

    Queue::assertPushed(RunBulkNodeOperation::class, fn (RunBulkNodeOperation $job): bool => $job->action === BulkNodeAction::AddTag
        && $job->nodeIds === ['1', '2']
        && $job->tag === 'tag:server');

    $response->assertRedirectContains('/devices?bulk=');
});

test('the index reports a queued operation', function () {
    $operation = $this->operations->create(BulkNodeAction::Expire, 2);

    $this->actingAs($this->admin)
        ->get(route('devices.index', ['bulk' => $operation->id]))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('bulkOperation.status', 'queued')
            ->where('bulkOperation.total', 2));
});

test('an invalid operation id is ignored', function () {
    $this->actingAs($this->admin)
        ->get(route('devices.index', ['bulk' => '../../etc']))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('bulkOperation', null));
});

test('bulk tags must be declared in the policy', function () {
    Queue::fake([RunBulkNodeOperation::class]);

    $this->actingAs($this->admin)
        ->post(route('devices.bulk.tags'), ['action' => 'add-tag', 'tag' => 'tag:unknown', 'nodeIds' => ['1']])
        ->assertSessionHasErrors('tag');

    Queue::assertNotPushed(RunBulkNodeOperation::class);
});

test('a tag dropped from the policy can still be removed in bulk', function () {
    Queue::fake([RunBulkNodeOperation::class]);

    $this->actingAs($this->admin)
        ->post(route('devices.bulk.tags'), ['action' => 'remove-tag', 'tag' => 'tag:retired', 'nodeIds' => ['1']])
        ->assertSessionHasNoErrors();

    Queue::assertPushed(RunBulkNodeOperation::class);
});

test('bulk actions need at least one numeric node id', function (array $nodeIds) {
    Queue::fake([RunBulkNodeOperation::class]);

    $this->actingAs($this->admin)
        ->post(route('devices.bulk.tags'), ['action' => 'add-tag', 'tag' => 'tag:server', 'nodeIds' => $nodeIds])
        ->assertSessionHasErrors();

    Queue::assertNotPushed(RunBulkNodeOperation::class);
})->with(['empty' => [[]], 'not numeric' => [['abc']]]);

test('bulk expire and delete require password confirmation', function (string $method, string $route, array $payload) {
    Queue::fake([RunBulkNodeOperation::class]);

    $this->actingAs($this->admin)
        ->call($method, route($route), $payload)
        ->assertRedirect(route('password.confirm'));

    Queue::assertNotPushed(RunBulkNodeOperation::class);
})->with([
    'expire' => ['POST', 'devices.bulk.expire', ['nodeIds' => ['1']]],
    'delete' => ['DELETE', 'devices.bulk.destroy', ['nodeIds' => ['1'], 'confirmation' => 'delete']],
]);

test('bulk delete needs the word delete typed', function () {
    Queue::fake([RunBulkNodeOperation::class]);

    $this->actingAs($this->admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('devices.bulk.destroy'), ['nodeIds' => ['1'], 'confirmation' => 'yes'])
        ->assertSessionHasErrors(['confirmation' => 'Type delete to confirm.']);

    Queue::assertNotPushed(RunBulkNodeOperation::class);
});

test('adding a tag keeps each node\'s existing tags', function () {
    runBulkOperation(BulkNodeAction::AddTag, ['2', '4'], 'tag:router');

    expect($this->headscale->getNode('2')->tags)->toBe(['tag:server', 'tag:media', 'tag:router'])
        ->and($this->headscale->getNode('4')->tags)->toBe(['tag:router']);
});

test('adding a tag a node already has does not duplicate it', function () {
    runBulkOperation(BulkNodeAction::AddTag, ['2'], 'tag:server');

    expect($this->headscale->getNode('2')->tags)->toBe(['tag:media', 'tag:server']);
});

test('removing a tag keeps each node\'s other tags', function () {
    runBulkOperation(BulkNodeAction::RemoveTag, ['2'], 'tag:server');

    expect($this->headscale->getNode('2')->tags)->toBe(['tag:media']);
});

test('bulk expire and delete act on every selected node', function () {
    runBulkOperation(BulkNodeAction::Expire, ['4', '6']);

    expect($this->headscale->getNode('4')->expiryStatus->value)->toBe('expired')
        ->and($this->headscale->getNode('6')->expiryStatus->value)->toBe('expired');

    runBulkOperation(BulkNodeAction::Delete, ['4', '6']);

    expect(collect($this->headscale->listNodes())->pluck('id'))->not->toContain('4')->not->toContain('6');
});

test('a partial failure reports each node honestly', function () {
    $operation = runBulkOperation(BulkNodeAction::AddTag, ['2', '999'], 'tag:router');

    expect($operation->status)->toBe(BulkOperationStatus::Finished)
        ->and($operation->results)->toHaveCount(2)
        ->and($operation->results[0]->succeeded)->toBeTrue()
        ->and($operation->results[1]->succeeded)->toBeFalse()
        ->and($operation->results[1]->message)->toBe('This device no longer exists.');
});

test('a job that cannot finish marks the operation failed', function () {
    $operation = $this->operations->create(BulkNodeAction::Expire, 1);

    (new RunBulkNodeOperation($operation->id, BulkNodeAction::Expire, ['1']))
        ->failed(new HeadscaleException('nope', GrpcStatus::Unavailable));

    $stored = $this->operations->find($operation->id);

    expect($stored->status)->toBe(BulkOperationStatus::Failed)
        ->and($stored->failureMessage)->toBe('Headscale is unavailable right now.');
});

test('the job reads the node list fresh, so a stale cache cannot overwrite tags', function () {
    useHeadscaleHttpDriver();

    Http::fake([
        'headscale.test/api/v1/node' => Http::sequence()
            ->push(['nodes' => [nodePayload(['tags' => ['tag:old']])]])
            ->push(['nodes' => [nodePayload(['tags' => ['tag:current']])]]),
        'headscale.test/api/v1/node/7/tags' => Http::response(['node' => nodePayload()]),
    ]);

    app(HeadscaleClient::class)->listNodes();

    runBulkOperation(BulkNodeAction::AddTag, ['7'], 'tag:new');

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/node/7/tags')
        && $request->data() === ['tags' => ['tag:current', 'tag:new']]);
});

test('the http driver reports each pooled request on its own', function () {
    Http::fake([
        'headscale.test/api/v1/node/1/tags' => Http::response(['node' => nodePayload()]),
        'headscale.test/api/v1/node/2/tags' => Http::response(['code' => 3, 'message' => 'invalid tag'], 400),
        'headscale.test/api/v1/node/3/tags' => Http::failedConnection(),
    ]);

    $outcomes = (new HttpHeadscaleClient('https://headscale.test', 'test-api-key'))->setTagsInBulk([
        '1' => ['tag:a'],
        '2' => ['tag:a'],
        '3' => ['tag:a'],
    ]);

    expect($outcomes[1])->toBeNull()
        ->and($outcomes[2])->toBe('Invalid tag')
        ->and($outcomes[3])->toBe('Headscale is unavailable right now.');

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer test-api-key'));
});

test('the http driver sends bulk expire and delete to each node', function () {
    Http::fake([
        'headscale.test/api/v1/node/1/expire' => Http::response(['node' => nodePayload()]),
        'headscale.test/api/v1/node/2' => Http::response([]),
    ]);

    $client = new HttpHeadscaleClient('https://headscale.test', 'test-api-key');

    expect($client->expireNodesInBulk(['1']))->toBe([1 => null])
        ->and($client->deleteNodesInBulk(['2']))->toBe([2 => null])
        ->and($client->expireNodesInBulk([]))->toBe([]);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && str_ends_with($request->url(), '/node/1/expire'));
    Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE' && str_ends_with($request->url(), '/node/2'));
});
