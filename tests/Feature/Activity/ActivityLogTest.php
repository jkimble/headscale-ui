<?php

use App\Enums\ActivityAction;
use App\Enums\ActivityResult;
use App\Enums\BulkNodeAction;
use App\Jobs\RunBulkNodeOperation;
use App\Models\Activity;
use App\Models\User;
use App\Services\ActivityLog;
use App\Services\Headscale\BulkOperationStore;
use App\Services\Headscale\HeadscaleClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->admin = User::factory()->create(['name' => 'Sam Admin']);
});

test('guests can not see the log', function () {
    $this->get(route('activity.index'))->assertRedirect(route('login'));
});

test('the page shows the newest entries first, a page at a time', function () {
    Activity::factory()->count(51)->create();
    $newest = Activity::factory()->create(['summary' => 'The newest one']);

    $this->actingAs($this->admin)
        ->get(route('activity.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('activity/index')
            ->has('activity.data', 50)
            ->where('activity.data.0.id', $newest->id)
            ->where('activity.data.0.label', 'Renamed a device')
            ->where('activity.last_page', 2));
});

test('every change through the app is logged with who did it', function (string $method, Closure $uri, array $data, ActivityAction $action, ?string $targetId) {
    $this->actingAs($this->admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->from('/dashboard')
        ->call($method, $uri(), $data)
        ->assertSessionHasNoErrors();

    $entry = Activity::query()->sole();

    expect($entry->action)->toBe($action)
        ->and($entry->actor)->toBe('Sam Admin')
        ->and($entry->target_type)->toBe($action->targetType())
        ->and($entry->target_id)->toBe($targetId)
        ->and($entry->result)->toBe(ActivityResult::Succeeded);
})->with([
    'rename device' => ['POST', fn () => route('devices.rename', '4'), ['name' => 'renamed'], ActivityAction::DeviceRenamed, '4'],
    'device tags' => ['POST', fn () => route('devices.tags', '4'), ['tags' => ['tag:server']], ActivityAction::DeviceTagsUpdated, '4'],
    'device routes' => ['POST', fn () => route('devices.routes', '4'), ['routes' => []], ActivityAction::DeviceRoutesUpdated, '4'],
    'device expiry' => ['POST', fn () => route('devices.expire', '4'), ['action' => 'disable'], ActivityAction::DeviceExpiryChanged, '4'],
    'create user' => ['POST', fn () => route('users.store'), ['name' => 'dana'], ActivityAction::UserCreated, null],
    'rename user' => ['POST', fn () => route('users.rename', '4'), ['name' => 'visitor'], ActivityAction::UserRenamed, '4'],
    'delete user' => ['DELETE', fn () => route('users.destroy', '4'), ['confirmation' => 'guest'], ActivityAction::UserDeleted, '4'],
    'create key' => ['POST', fn () => route('pre-auth-keys.store'), ['userId' => '1', 'reusable' => false, 'ephemeral' => false, 'expiry' => '1d', 'aclTags' => []], ActivityAction::PreAuthKeyCreated, null],
    'expire key' => ['POST', fn () => route('pre-auth-keys.expire', '2'), [], ActivityAction::PreAuthKeyExpired, '2'],
    'delete key' => ['DELETE', fn () => route('pre-auth-keys.destroy', '2'), [], ActivityAction::PreAuthKeyDeleted, '2'],
]);

test('deleting a device logs its name, which is gone afterwards', function () {
    $device = app(HeadscaleClient::class)->getNode('4');

    $this->actingAs($this->admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('devices.destroy', '4'), ['confirmation' => $device->givenName]);

    expect(Activity::query()->sole()->summary)->toBe($device->givenName);
});

test('route changes are logged', function () {
    useHeadscaleHttpDriver();

    Http::fake(fn (Request $request) => Http::response(['node' => nodePayload([
        'availableRoutes' => ['10.0.0.0/24', '0.0.0.0/0', '::/0'],
        'approvedRoutes' => ['10.0.0.0/24'],
    ])]));

    $this->actingAs($this->admin)->from('/routes')
        ->post(route('routes.revoke'), ['nodeId' => '7', 'route' => '10.0.0.0/24'])
        ->assertSessionHasNoErrors();
    $this->post(route('routes.approve'), ['nodeId' => '7', 'route' => '10.0.0.0/24'])
        ->assertSessionHasNoErrors();
    $this->post(route('routes.exit-node', '7'), ['enabled' => true])
        ->assertSessionHasNoErrors();

    expect(Activity::query()->orderBy('id')->pluck('action')->all())->toBe([
        ActivityAction::RouteRevoked,
        ActivityAction::RouteApproved,
        ActivityAction::ExitNodeChanged,
    ])->and(Activity::query()->orderBy('id')->first()->summary)->toBe('10.0.0.0/24');
});

test('a refused change is logged as failed with the reason', function () {
    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/api/v1/node/7/rename/*' => Http::response(['code' => 3, 'message' => 'name is taken'], 400)]);

    $this->actingAs($this->admin)
        ->from('/devices/7')
        ->post(route('devices.rename', '7'), ['name' => 'renamed'])
        ->assertSessionHasErrors('name');

    $entry = Activity::query()->sole();

    expect($entry->result)->toBe(ActivityResult::Failed)
        ->and($entry->message)->toBe('Name is taken');
});

test('a change refused by validation never reached headscale, so it is not logged', function () {
    $this->actingAs($this->admin)
        ->from('/users')
        ->post(route('users.store'), ['name' => ''])
        ->assertSessionHasErrors('name');

    expect(Activity::query()->count())->toBe(0);
});

test('saving the policy logs the note but never the policy', function () {
    $this->actingAs($this->admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->from(route('policy.index'))
        ->put(route('policy.update'), [
            'body' => '{"hosts": {"secret-host": "10.1.2.3/32"}}',
            'baseUpdatedAt' => app(HeadscaleClient::class)->getPolicy()->updatedAt,
            'note' => 'Added a host',
        ])
        ->assertSessionHasNoErrors();

    $entry = Activity::query()->sole();

    expect($entry->action)->toBe(ActivityAction::PolicySaved)
        ->and($entry->summary)->toBe('Added a host')
        ->and($entry->toJson())->not->toContain('secret-host');
});

test('a new pre-auth key secret is never logged', function () {
    useHeadscaleHttpDriver();

    Http::fake([
        'headscale.test/api/v1/policy' => Http::response(['policy' => '{}', 'updatedAt' => '2026-11-01T00:00:00Z']),
        'headscale.test/api/v1/preauthkey' => Http::response(['preAuthKey' => [
            'id' => '9',
            'key' => 'hskey-auth-the-full-secret',
        ]]),
    ]);

    $this->actingAs($this->admin)
        ->from(route('pre-auth-keys.index'))
        ->post(route('pre-auth-keys.store'), ['userId' => '1', 'reusable' => false, 'ephemeral' => false, 'expiry' => '1d', 'aclTags' => []]);

    expect(Activity::query()->sole()->toJson())->not->toContain('the-full-secret');
});

test('long text is cut to fit rather than failing the change', function () {
    $this->actingAs($this->admin);

    app(ActivityLog::class)->record(ActivityAction::PolicySaved, summary: str_repeat('a', 500));

    expect(strlen((string) Activity::query()->sole()->summary))->toBeLessThanOrEqual(255);
});

test('a bulk action is logged once with its outcome and who started it', function (array $nodeIds, ActivityResult $result, string $summary) {
    $operation = app(BulkOperationStore::class)->create(BulkNodeAction::Expire, count($nodeIds));

    RunBulkNodeOperation::dispatchSync($operation->id, BulkNodeAction::Expire, $nodeIds, actor: 'Sam Admin');

    $entry = Activity::query()->sole();

    expect($entry->action)->toBe(ActivityAction::DevicesExpired)
        ->and($entry->actor)->toBe('Sam Admin')
        ->and($entry->result)->toBe($result)
        ->and($entry->summary)->toBe($summary);
})->with([
    'all worked' => [['1', '2'], ActivityResult::Succeeded, '2 devices'],
    'some failed' => [['1', '999'], ActivityResult::Partial, '2 devices, 1 failed'],
    'all failed' => [['998', '999'], ActivityResult::Failed, '2 devices, 2 failed'],
]);

test('starting a bulk action passes along who did it', function () {
    Queue::fake();

    $this->actingAs($this->admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('devices.bulk.expire'), ['nodeIds' => ['1']]);

    Queue::assertPushed(
        RunBulkNodeOperation::class,
        fn (RunBulkNodeOperation $job): bool => $job->actor === 'Sam Admin',
    );
});
