<?php

use App\Enums\PolicyStatus;
use App\Exceptions\HeadscaleException;
use App\Services\Headscale\HttpHeadscaleClient;
use App\Services\Headscale\PolicyState;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->policyState = new PolicyState(new HttpHeadscaleClient('https://headscale.test', 'test-api-key'));
});

test('a policy with an update time is stored in the database and editable', function () {
    Http::fake(['headscale.test/api/v1/policy' => Http::response([
        'policy' => '{"acls": []}',
        'updatedAt' => '2026-11-01T21:41:16.845615055Z',
    ])]);

    $snapshot = $this->policyState->load();

    expect($snapshot->status)->toBe(PolicyStatus::Stored)
        ->and($snapshot->body)->toBe('{"acls": []}')
        ->and($snapshot->updatedAt)->toBe('2026-11-01T21:41:16.845615055Z')
        ->and($snapshot->isEditable)->toBeTrue();
});

test('a policy with no update time comes from a file and is read-only', function (array $response) {
    Http::fake(['headscale.test/api/v1/policy' => Http::response($response)]);

    $snapshot = $this->policyState->load();

    expect($snapshot->status)->toBe(PolicyStatus::FileBacked)
        ->and($snapshot->body)->toBe('{"acls": []}')
        ->and($snapshot->isEditable)->toBeFalse();
})->with([
    'field missing' => [['policy' => '{"acls": []}']],
    'field null' => [['policy' => '{"acls": []}', 'updatedAt' => null]],
]);

test('database mode with no policy is editable', function () {
    Http::fake(['headscale.test/api/v1/policy' => Http::response(
        ['code' => 2, 'message' => 'loading ACL from database: acl policy not found'],
        500,
    )]);

    $snapshot = $this->policyState->load();

    expect($snapshot->status)->toBe(PolicyStatus::NotSet)
        ->and($snapshot->body)->toBe('')
        ->and($snapshot->isEditable)->toBeTrue();
});

test('a blank policy in the database counts as no policy', function () {
    Http::fake(['headscale.test/api/v1/policy' => Http::response(['policy' => '', 'updatedAt' => '2026-11-01T21:41:16Z'])]);

    expect($this->policyState->load()->status)->toBe(PolicyStatus::NotSet);
});

test('file mode with no file is read-only', function () {
    Http::fake(['headscale.test/api/v1/policy' => Http::response(headscaleFixture('policy-unreadable-error'), 500)]);

    $snapshot = $this->policyState->load();

    expect($snapshot->status)->toBe(PolicyStatus::FileMissing)
        ->and($snapshot->isEditable)->toBeFalse();
});

test('other failures are not mistaken for a missing policy', function () {
    Http::fake(['headscale.test/api/v1/policy' => Http::response(['code' => 16, 'message' => 'unauthorized'], 401)]);

    $this->policyState->load();
})->throws(HeadscaleException::class);
