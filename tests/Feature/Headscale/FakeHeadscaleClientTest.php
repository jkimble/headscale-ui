<?php

use App\Enums\GrpcStatus;
use App\Exceptions\HeadscaleException;
use App\Services\Headscale\FakeHeadscaleClient;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->client = new FakeHeadscaleClient;
});

test('changes survive into a new instance, as they must between PHP requests', function () {
    $this->client->renameNode('2', 'renamed-nas');

    expect((new FakeHeadscaleClient)->getNode('2')->givenName)->toBe('renamed-nas');
});

test('the fixtures cover the states the ui has to show', function () {
    $nodes = collect($this->client->listNodes());

    expect($nodes->where('online', true))->not->toBeEmpty()
        ->and($nodes->where('online', false))->not->toBeEmpty()
        ->and($nodes->filter(fn ($node) => in_array('0.0.0.0/0', $node->availableRoutes, true)))->not->toBeEmpty()
        ->and($nodes->filter(fn ($node) => array_diff($node->availableRoutes, $node->approvedRoutes) !== []))->not->toBeEmpty()
        ->and($nodes->filter(fn ($node) => $node->tags !== []))->not->toBeEmpty()
        ->and(collect($this->client->listUsers())->where('provider', 'oidc'))->not->toBeEmpty();
});

test('nodes can be filtered by user name', function () {
    $names = collect($this->client->listNodes('carol'))->pluck('user.name')->unique()->all();

    expect($names)->toBe(['carol']);
});

test('filtering nodes by an unknown user fails like the real server', function () {
    $this->client->listNodes('nobody');
})->throws(HeadscaleException::class, 'user not found');

test('set tags replaces the whole list', function () {
    $node = $this->client->setTags('2', ['tag:server']);

    expect($node->tags)->toBe(['tag:server']);
});

test('set tags rejects tags that are not prefixed or not declared in the policy', function (string $tag) {
    $this->client->setTags('2', [$tag]);
})->with(['not prefixed' => 'server', 'undeclared' => 'tag:unknown'])
    ->throws(HeadscaleException::class, 'invalid or not permitted');

test('approved routes replace the whole list and only available ones become subnet routes', function () {
    $node = $this->client->setApprovedRoutes('3', ['10.20.1.0/24', '172.16.0.0/24']);

    expect($node->approvedRoutes)->toBe(['10.20.1.0/24', '172.16.0.0/24'])
        ->and($node->subnetRoutes)->toBe(['10.20.1.0/24']);
});

test('approved routes must be valid cidr prefixes', function (string $route) {
    $this->client->setApprovedRoutes('3', [$route]);
})->with(['no prefix' => '10.0.0.1', 'not an address' => 'nope/24', 'prefix too long' => '10.0.0.0/33'])
    ->throws(HeadscaleException::class, 'not a valid prefix');

test('expire logs out now, sets a date, or disables expiry', function () {
    $this->freezeTime();

    $loggedOut = $this->client->expireNode('4');
    $dated = $this->client->expireNode('4', CarbonImmutable::parse('2030-01-02T03:04:05Z'));
    $disabled = $this->client->expireNode('4', disableExpiry: true);

    expect(CarbonImmutable::parse($loggedOut->expiry)->toDateTimeString())->toBe(now()->toDateTimeString())
        ->and($dated->expiry)->toStartWith('2030-01-02T03:04:05')
        ->and($disabled->expiry)->toBeNull();
});

test('a backfill without confirmation is refused, as it is on a real server', function () {
    $this->client->backfillNodeIps();
})->throws(HeadscaleException::class, 'not confirmed, aborting');

test('a backfill reports the changes it made and has nothing left to do', function () {
    $changes = $this->client->backfillNodeIps(confirmed: true)->changes;

    expect($changes)->not->toBeEmpty()
        ->and($this->client->backfillNodeIps(confirmed: true)->changes)->toBe([]);
});

test('a user with nodes cannot be deleted', function () {
    $this->client->deleteUser('1');
})->throws(HeadscaleException::class, 'user not empty');

test('a user without nodes can be deleted along with their keys', function () {
    $user = $this->client->createUser('temp');
    $this->client->createPreAuthKey($user->id);

    $this->client->deleteUser($user->id);

    expect($this->client->listUsers(name: 'temp'))->toBe([])
        ->and(collect($this->client->listPreAuthKeys())->pluck('user.name'))->not->toContain('temp');
});

test('duplicate user names are refused', function () {
    $this->client->createUser('alice');
})->throws(HeadscaleException::class, 'user already exists');

test('a new pre-auth key shows its secret once and is masked afterwards', function () {
    $created = $this->client->createPreAuthKey('1', reusable: true, aclTags: ['tag:server']);

    $listed = collect($this->client->listPreAuthKeys())->firstWhere('id', $created->id);

    expect($created->key)->toStartWith('hskey-auth-')->not->toEndWith('***')
        ->and($listed->key)->toEndWith('***')
        ->and($listed->reusable)->toBeTrue()
        ->and($listed->aclTags)->toBe(['tag:server']);
});

test('a new api key is listed by prefix without its secret', function () {
    $created = $this->client->createApiKey();

    $prefixes = collect($this->client->listApiKeys())->pluck('prefix');

    expect($prefixes)->toContain(str($created->apiKey)->beforeLast('-')->append('-***')->toString())
        ->and(json_encode($this->client->listApiKeys()))->not->toContain($created->apiKey);
});

test('api keys can be deleted by prefix', function () {
    $this->client->deleteApiKey('hskey-api-kp4qmXv2a1bc-***');

    expect(collect($this->client->listApiKeys())->pluck('prefix'))->not->toContain('hskey-api-kp4qmXv2a1bc-***');
});

test('policy check accepts hujson comments and trailing commas', function () {
    $this->client->checkPolicy($this->client->getPolicy()->policy);
})->throwsNoExceptions();

test('policy check rejects malformed policies', function () {
    $this->client->checkPolicy('{ not valid');
})->throws(HeadscaleException::class, 'parsing HuJSON');

test('a saved policy decides which tags are permitted', function () {
    $this->client->setPolicy('{"tagOwners": {"tag:new": ["alice@"]}}');

    expect($this->client->setTags('2', ['tag:new'])->tags)->toBe(['tag:new']);
});

test('missing records report not found', function (Closure $call) {
    try {
        $call($this->client);

        $this->fail('Expected a HeadscaleException.');
    } catch (HeadscaleException $exception) {
        expect($exception->status)->toBe(GrpcStatus::NotFound);
    }
})->with([
    'node' => [fn ($client) => $client->getNode('999')],
    'user' => [fn ($client) => $client->renameUser('999', 'x')],
    'pre-auth key' => [fn ($client) => $client->expirePreAuthKey('999')],
    'api key' => [fn ($client) => $client->expireApiKey(id: '999')],
    'owner of a new node' => [fn ($client) => $client->registerNode('nobody', 'hskey-authreq-abcdefghijklmnopqrstuvwx')],
]);
