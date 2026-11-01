<?php

use App\Services\Headscale\DeclaredTags;
use App\Services\Headscale\HttpHeadscaleClient;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->declaredTags = new DeclaredTags(new HttpHeadscaleClient('https://headscale.test', 'test-api-key'));
});

test('it lists the tags in tagOwners', function () {
    Http::fake(['headscale.test/api/v1/policy' => Http::response([
        'policy' => '{"tagOwners": {"tag:web": ["alice@"], "tag:db": ["alice@"],},}',
    ])]);

    $catalog = $this->declaredTags->load();

    expect($catalog->policyReadable)->toBeTrue()
        ->and($catalog->tags)->toBe(['tag:web', 'tag:db']);
});

test('a policy without tagOwners declares no tags', function () {
    Http::fake(['headscale.test/api/v1/policy' => Http::response(['policy' => '{"acls": []}'])]);

    $catalog = $this->declaredTags->load();

    expect($catalog->policyReadable)->toBeTrue()
        ->and($catalog->tags)->toBe([]);
});

test('a server with no readable policy is reported, as the live server behaves', function () {
    Http::fake(['headscale.test/api/v1/policy' => Http::response(headscaleFixture('policy-unreadable-error'), 500)]);

    $catalog = $this->declaredTags->load();

    expect($catalog->policyReadable)->toBeFalse()
        ->and($catalog->tags)->toBe([]);
});
