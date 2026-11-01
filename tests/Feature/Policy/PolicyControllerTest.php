<?php

use App\Enums\PolicyStatus;
use App\Models\PolicyVersion;
use App\Models\User;
use App\Services\Headscale\HeadscaleClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

const VALID_POLICY = "{\n  \"grants\": [\n    {\"src\": [\"*\"], \"dst\": [\"*\"], \"ip\": [\"*\"]},\n  ],\n}\n";

const SAVED_AT = '2026-11-01T21:41:16.845615055Z';

beforeEach(function () {
    $this->user = User::factory()->create(['name' => 'Sam Admin']);
});

/**
 * Fake a headscale server in database mode holding the given policy.
 */
function fakeStoredPolicy(string $body = '{"acls": []}', string $updatedAt = SAVED_AT): void
{
    useHeadscaleHttpDriver();

    Http::fake([
        'headscale.test/api/v1/policy/check' => Http::response([]),
        'headscale.test/api/v1/policy' => function (Request $request) use ($body, $updatedAt) {
            return $request->method() === 'PUT'
                ? Http::response(['policy' => $request['policy'], 'updatedAt' => '2026-11-02T00:00:00Z'])
                : Http::response(['policy' => $body, 'updatedAt' => $updatedAt]);
        },
    ]);
}

/**
 * Send a save with the password already confirmed.
 *
 * @param  array<string, mixed>  $data
 */
function savePolicy(array $data = []): mixed
{
    return test()->actingAs(test()->user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->from(route('policy.index'))
        ->put(route('policy.update'), [
            'body' => VALID_POLICY,
            'baseUpdatedAt' => SAVED_AT,
            ...$data,
        ]);
}

test('guests are redirected to the login page', function () {
    $this->get(route('policy.index'))->assertRedirect(route('login'));
    $this->post(route('policy.check'), ['body' => '{}'])->assertRedirect(route('login'));
    $this->put(route('policy.update'), ['body' => '{}'])->assertRedirect(route('login'));
});

test('the page defers the policy and analysis but shows history at once', function () {
    PolicyVersion::factory()->create(['note' => 'Tightened the rules']);

    $this->actingAs($this->user)
        ->get(route('policy.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('policy/index')
            ->missing('policy')
            ->missing('analysis')
            ->has('versions', 1)
            ->where('versions.0.note', 'Tightened the rules'));
});

test('the deferred props hold the policy and its analysis', function () {
    $response = $this->actingAs($this->user)
        ->withHeaders(partialReloadHeaders('policy/index', 'policy,analysis'))
        ->get(route('policy.index'))
        ->assertOk();

    expect($response->json('props.policy.status'))->toBe(PolicyStatus::Stored->value)
        ->and($response->json('props.policy.isEditable'))->toBeTrue()
        ->and($response->json('props.analysis.rules'))->toHaveCount(2)
        ->and($response->json('props.analysis.tagOwners'))->toHaveCount(3)
        ->and($response->json('props.analysis.matrix.nodes'))->not->toBeEmpty();
});

test('the page works with no policy on the server', function () {
    config(['headscale.fake_policy' => 'unset']);

    $response = $this->actingAs($this->user)
        ->withHeaders(partialReloadHeaders('policy/index', 'policy,analysis'))
        ->get(route('policy.index'))
        ->assertOk();

    expect($response->json('props.policy.status'))->toBe(PolicyStatus::NotSet->value)
        ->and($response->json('props.policy.isEditable'))->toBeTrue()
        ->and($response->json('props.analysis'))->toBeNull();
});

test('the page reports an unreachable server through the rescued prop', function () {
    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/*' => Http::failedConnection()]);

    $response = $this->actingAs($this->user)
        ->withHeaders(partialReloadHeaders('policy/index', 'policy'))
        ->get(route('policy.index'))
        ->assertOk();

    expect($response->json('rescuedProps'))->toContain('policy');
});

test('a valid draft comes back with warnings for names that match nothing', function () {
    $this->actingAs($this->user)
        ->post(route('policy.check'), ['body' => '{"groups": {"group:x": ["nobody@"]}, "hosts": {"old": "100.99.0.1/32"}}'])
        ->assertOk()
        ->assertJson([
            'valid' => true,
            'warnings' => [
                "nobody@ doesn't match any headscale user, so it gives no access.",
                "Host old (100.99.0.1/32) doesn't match any device or approved route.",
            ],
        ]);
});

test('a refused draft comes back with the position headscale gave', function () {
    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/api/v1/policy/check' => Http::response([
        'code' => 3,
        'message' => "parsing policy: parsing HuJSON: hujson: line 4, column 3: invalid character ']'",
    ], 400)]);

    $this->actingAs($this->user)
        ->post(route('policy.check'), ['body' => '{'])
        ->assertOk()
        ->assertJson(['valid' => false, 'line' => 4, 'column' => 3])
        ->assertJsonPath('message', "Parsing policy: parsing HuJSON: hujson: line 4, column 3: invalid character ']'");
});

test('a refusal with no position still explains itself', function () {
    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/api/v1/policy/check' => Http::response([
        'code' => 3,
        'message' => 'parsing policy: group not defined in policy: "group:missing"',
    ], 400)]);

    $this->actingAs($this->user)
        ->post(route('policy.check'), ['body' => '{}'])
        ->assertOk()
        ->assertJson(['valid' => false, 'line' => null])
        ->assertJsonPath('message', 'Parsing policy: group not defined in policy: "group:missing"');
});

test('checking does not depend on being able to work out warnings', function () {
    useHeadscaleHttpDriver();

    Http::fake([
        'headscale.test/api/v1/policy/check' => Http::response([]),
        'headscale.test/api/v1/node' => Http::response(['code' => 14, 'message' => 'unavailable'], 503),
    ]);

    $this->actingAs($this->user)
        ->post(route('policy.check'), ['body' => '{}'])
        ->assertOk()
        ->assertJson(['valid' => true, 'warnings' => []]);
});

test('a draft is required', function () {
    $this->actingAs($this->user)
        ->from(route('policy.index'))
        ->post(route('policy.check'), ['body' => ''])
        ->assertSessionHasErrors('body');
});

test('saving needs a recently confirmed password', function () {
    fakeStoredPolicy();

    $this->actingAs($this->user)
        ->put(route('policy.update'), ['body' => VALID_POLICY, 'baseUpdatedAt' => SAVED_AT])
        ->assertRedirect(route('password.confirm'));

    Http::assertNotSent(fn (Request $request): bool => $request->method() === 'PUT');
    expect(PolicyVersion::query()->count())->toBe(0);
});

test('saving validates, writes the policy verbatim and records who did it', function () {
    fakeStoredPolicy(VALID_POLICY.'// earlier');
    PolicyVersion::factory()->create(['body' => VALID_POLICY.'// earlier']);

    savePolicy(['note' => 'Opened the media server'])
        ->assertRedirect(route('policy.index'))
        ->assertInertiaFlash('toast.message', 'Policy saved.');

    Http::assertSentInOrder([
        fn (Request $request): bool => $request->method() === 'GET' && str_ends_with($request->url(), '/policy'),
        fn (Request $request): bool => str_ends_with($request->url(), '/policy/check') && $request['policy'] === VALID_POLICY,
        fn (Request $request): bool => $request->method() === 'PUT' && $request['policy'] === VALID_POLICY,
    ]);

    $version = PolicyVersion::query()->latest('id')->firstOrFail();

    expect($version->body)->toBe(VALID_POLICY)
        ->and($version->author)->toBe('Sam Admin')
        ->and($version->note)->toBe('Opened the media server');
});

test('a policy set outside this app is kept before it is replaced', function () {
    fakeStoredPolicy('{"acls": ["set by hand"]}');
    PolicyVersion::factory()->create(['body' => '{"acls": ["older"]}']);

    savePolicy()->assertSessionHasNoErrors();

    $versions = PolicyVersion::query()->orderBy('id')->get();

    expect($versions)->toHaveCount(3)
        ->and($versions[1]->body)->toBe('{"acls": ["set by hand"]}')
        ->and($versions[1]->author)->toBeNull()
        ->and($versions[2]->body)->toBe(VALID_POLICY);
});

test('the first policy on an empty server has nothing to keep', function () {
    useHeadscaleHttpDriver();

    Http::fake([
        'headscale.test/api/v1/policy/check' => Http::response([]),
        'headscale.test/api/v1/policy' => function (Request $request) {
            return $request->method() === 'PUT'
                ? Http::response(['policy' => $request['policy'], 'updatedAt' => SAVED_AT])
                : Http::response(['code' => 2, 'message' => 'loading ACL from database: acl policy not found'], 500);
        },
    ]);

    savePolicy(['baseUpdatedAt' => null])->assertSessionHasNoErrors();

    expect(PolicyVersion::query()->count())->toBe(1);
});

test('a policy changed since the editor loaded is not overwritten', function () {
    fakeStoredPolicy(updatedAt: '2026-11-01T22:00:00Z');

    savePolicy()->assertSessionHasErrors('baseUpdatedAt');

    Http::assertNotSent(fn (Request $request): bool => $request->method() === 'PUT');
    expect(PolicyVersion::query()->count())->toBe(0);
});

test('a policy headscale refuses is not saved or recorded', function () {
    useHeadscaleHttpDriver();

    Http::fake([
        'headscale.test/api/v1/policy/check' => Http::response(['code' => 3, 'message' => 'parsing policy: unknown field'], 400),
        'headscale.test/api/v1/policy' => Http::response(['policy' => '{}', 'updatedAt' => SAVED_AT]),
    ]);

    savePolicy()->assertSessionHasErrors(['body' => 'Parsing policy: unknown field']);

    Http::assertNotSent(fn (Request $request): bool => $request->method() === 'PUT');
    expect(PolicyVersion::query()->count())->toBe(0);
});

test('a failed write adds no new version', function () {
    useHeadscaleHttpDriver();

    Http::fake([
        'headscale.test/api/v1/policy/check' => Http::response([]),
        'headscale.test/api/v1/policy' => function (Request $request) {
            return $request->method() === 'PUT'
                ? Http::response(['code' => 2, 'message' => 'setting policy: failed'], 500)
                : Http::response(['policy' => '{"acls": []}', 'updatedAt' => SAVED_AT]);
        },
    ]);

    savePolicy()->assertSessionHasErrors('body');

    $versions = PolicyVersion::query()->pluck('body')->all();

    expect($versions)->toBe(['{"acls": []}']);
});

test('a policy kept in a file can not be saved', function (string $mode) {
    config(['headscale.fake_policy' => $mode]);

    savePolicy(['baseUpdatedAt' => null])->assertSessionHasErrors('body');

    expect(PolicyVersion::query()->count())->toBe(0);
})->with(['file', 'no-file']);

test('the fake driver acts out each policy setup', function (string $mode, PolicyStatus $status) {
    config(['headscale.fake_policy' => $mode]);

    $response = $this->actingAs($this->user)
        ->withHeaders(partialReloadHeaders('policy/index', 'policy'))
        ->get(route('policy.index'));

    expect($response->json('props.policy.status'))->toBe($status->value);
})->with([
    'database' => ['database', PolicyStatus::Stored],
    'unset' => ['unset', PolicyStatus::NotSet],
    'file' => ['file', PolicyStatus::FileBacked],
    'no-file' => ['no-file', PolicyStatus::FileMissing],
]);

test('a first policy saved through the fake driver can be read back', function () {
    config(['headscale.fake_policy' => 'unset']);

    savePolicy(['baseUpdatedAt' => null])->assertSessionHasNoErrors();

    expect(app(HeadscaleClient::class)->getPolicy()->policy)->toBe(VALID_POLICY);
});

test('the api key never appears on the policy page', function () {
    fakeStoredPolicy();

    Http::fake(['headscale.test/api/v1/*' => Http::response(['nodes' => [], 'users' => []])]);

    $this->actingAs($this->user)
        ->withHeaders(partialReloadHeaders('policy/index', 'policy,analysis'))
        ->get(route('policy.index'))
        ->assertOk()
        ->assertDontSee(LEAK_TEST_API_KEY);
});
