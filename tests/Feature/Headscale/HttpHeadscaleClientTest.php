<?php

use App\Enums\GrpcStatus;
use App\Enums\RegisterMethod;
use App\Exceptions\HeadscaleException;
use App\Services\Headscale\HeadscaleClient;
use App\Services\Headscale\HttpHeadscaleClient;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function () {
    $this->client = new HttpHeadscaleClient('https://headscale.test', 'test-api-key');
});

test('every operation sends the documented request', function (Closure $call, string $method, string $path, ?array $body, array $response) {
    Http::fake(['headscale.test/*' => Http::response($response)]);

    $call($this->client);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->method() === $method
        && $request->url() === "https://headscale.test/api/v1/{$path}"
        && $request->hasHeader('Authorization', 'Bearer test-api-key')
        && ($body === null ? $request->body() === '' : $request->data() === $body));
})->with([
    'list nodes' => [fn (HeadscaleClient $client) => $client->listNodes(), 'GET', 'node', null, ['nodes' => []]],
    'list nodes by user' => [fn (HeadscaleClient $client) => $client->listNodes('alice'), 'GET', 'node?user=alice', null, ['nodes' => []]],
    'get node' => [fn (HeadscaleClient $client) => $client->getNode('7'), 'GET', 'node/7', null, ['node' => nodePayload()]],
    'delete node' => [fn (HeadscaleClient $client) => $client->deleteNode('7'), 'DELETE', 'node/7', null, []],
    'rename node' => [fn (HeadscaleClient $client) => $client->renameNode('7', 'new name'), 'POST', 'node/7/rename/new%20name', null, ['node' => nodePayload()]],
    'set tags' => [fn (HeadscaleClient $client) => $client->setTags('7', ['tag:a']), 'POST', 'node/7/tags', ['tags' => ['tag:a']], ['node' => nodePayload()]],
    'set approved routes' => [fn (HeadscaleClient $client) => $client->setApprovedRoutes('7', ['10.0.0.0/24']), 'POST', 'node/7/approve_routes', ['routes' => ['10.0.0.0/24']], ['node' => nodePayload()]],
    'expire node now' => [fn (HeadscaleClient $client) => $client->expireNode('7'), 'POST', 'node/7/expire', null, ['node' => nodePayload()]],
    'set node expiry' => [fn (HeadscaleClient $client) => $client->expireNode('7', CarbonImmutable::parse('2027-01-02T03:04:05Z')), 'POST', 'node/7/expire?expiry=2027-01-02T03%3A04%3A05Z', null, ['node' => nodePayload()]],
    'disable node expiry' => [fn (HeadscaleClient $client) => $client->expireNode('7', disableExpiry: true), 'POST', 'node/7/expire?disableExpiry=true', null, ['node' => nodePayload()]],
    'register node' => [fn (HeadscaleClient $client) => $client->registerNode('alice', 'hskey-authreq-abc'), 'POST', 'node/register?user=alice&key=hskey-authreq-abc', null, ['node' => nodePayload()]],
    'backfill confirmed' => [fn (HeadscaleClient $client) => $client->backfillNodeIps(confirmed: true), 'POST', 'node/backfillips?confirmed=true', null, ['changes' => []]],
    'debug create node' => [fn (HeadscaleClient $client) => $client->debugCreateNode('alice', 'hskey-authreq-abc', 'demo', ['10.0.0.0/24']), 'POST', 'debug/node', ['user' => 'alice', 'key' => 'hskey-authreq-abc', 'name' => 'demo', 'routes' => ['10.0.0.0/24']], ['node' => nodePayload()]],
    'list users' => [fn (HeadscaleClient $client) => $client->listUsers(), 'GET', 'user', null, ['users' => []]],
    'filter users' => [fn (HeadscaleClient $client) => $client->listUsers(name: 'alice'), 'GET', 'user?name=alice', null, ['users' => []]],
    'create user' => [fn (HeadscaleClient $client) => $client->createUser('alice', 'Alice', 'a@example.com', 'https://example.com/a.png'), 'POST', 'user', ['name' => 'alice', 'displayName' => 'Alice', 'email' => 'a@example.com', 'pictureUrl' => 'https://example.com/a.png'], ['user' => userPayload()]],
    'rename user' => [fn (HeadscaleClient $client) => $client->renameUser('3', 'bob'), 'POST', 'user/3/rename/bob', null, ['user' => userPayload()]],
    'delete user' => [fn (HeadscaleClient $client) => $client->deleteUser('3'), 'DELETE', 'user/3', null, []],
    'list pre-auth keys' => [fn (HeadscaleClient $client) => $client->listPreAuthKeys(), 'GET', 'preauthkey', null, ['preAuthKeys' => []]],
    'create pre-auth key' => [fn (HeadscaleClient $client) => $client->createPreAuthKey('3', reusable: true, expiration: CarbonImmutable::parse('2027-01-02T03:04:05Z'), aclTags: ['tag:a']), 'POST', 'preauthkey', ['user' => '3', 'reusable' => true, 'ephemeral' => false, 'expiration' => '2027-01-02T03:04:05Z', 'aclTags' => ['tag:a']], ['preAuthKey' => ['id' => '1']]],
    'expire pre-auth key' => [fn (HeadscaleClient $client) => $client->expirePreAuthKey('1'), 'POST', 'preauthkey/expire', ['id' => '1'], []],
    'delete pre-auth key' => [fn (HeadscaleClient $client) => $client->deletePreAuthKey('1'), 'DELETE', 'preauthkey?id=1', null, []],
    'list api keys' => [fn (HeadscaleClient $client) => $client->listApiKeys(), 'GET', 'apikey', null, ['apiKeys' => []]],
    'create api key' => [fn (HeadscaleClient $client) => $client->createApiKey(CarbonImmutable::parse('2027-01-02T03:04:05Z')), 'POST', 'apikey', ['expiration' => '2027-01-02T03:04:05Z'], ['apiKey' => 'hskey-api-secret']],
    'expire api key by prefix' => [fn (HeadscaleClient $client) => $client->expireApiKey(prefix: 'abc'), 'POST', 'apikey/expire', ['prefix' => 'abc'], []],
    'expire api key by id' => [fn (HeadscaleClient $client) => $client->expireApiKey(id: '5'), 'POST', 'apikey/expire', ['id' => '5'], []],
    'delete api key' => [fn (HeadscaleClient $client) => $client->deleteApiKey('hskey-api-abcdefghijkl-***'), 'DELETE', 'apikey/hskey-api-abcdefghijkl', null, []],
    'delete legacy api key' => [fn (HeadscaleClient $client) => $client->deleteApiKey('abcdefg***'), 'DELETE', 'apikey/abcdefg', null, []],
    'get policy' => [fn (HeadscaleClient $client) => $client->getPolicy(), 'GET', 'policy', null, ['policy' => '{}']],
    'set policy' => [fn (HeadscaleClient $client) => $client->setPolicy('{}'), 'PUT', 'policy', ['policy' => '{}'], ['policy' => '{}']],
    'check policy' => [fn (HeadscaleClient $client) => $client->checkPolicy('{}'), 'POST', 'policy/check', ['policy' => '{}'], []],
    'auth register' => [fn (HeadscaleClient $client) => $client->authRegister('alice', 'abc'), 'POST', 'auth/register', ['user' => 'alice', 'authId' => 'abc'], ['node' => nodePayload()]],
    'auth approve' => [fn (HeadscaleClient $client) => $client->authApprove('abc'), 'POST', 'auth/approve', ['authId' => 'abc'], []],
    'auth reject' => [fn (HeadscaleClient $client) => $client->authReject('abc'), 'POST', 'auth/reject', ['authId' => 'abc'], []],
    'health' => [fn (HeadscaleClient $client) => $client->health(), 'GET', 'health', null, ['databaseConnectivity' => true]],
]);

test('nodes hydrate with string ids and nested data', function () {
    Http::fake(['headscale.test/api/v1/node' => Http::response(['nodes' => [nodePayload([
        'id' => '18446744073709551615',
        'preAuthKey' => ['id' => '9', 'key' => 'hskey-auth-abc-***', 'user' => userPayload(), 'aclTags' => ['tag:a']],
    ])]])]);

    $node = $this->client->listNodes()[0];

    expect($node->id)->toBe('18446744073709551615')
        ->and($node->user->id)->toBe('3')
        ->and($node->registerMethod)->toBe(RegisterMethod::AuthKey)
        ->and($node->preAuthKey->aclTags)->toBe(['tag:a']);
});

test('fields the server omits fall back to empty values', function () {
    Http::fake(['headscale.test/api/v1/node/7' => Http::response(['node' => ['id' => '7', 'name' => 'nas']])]);

    $node = $this->client->getNode('7');

    expect($node->tags)->toBe([])
        ->and($node->user)->toBeNull()
        ->and($node->online)->toBeFalse()
        ->and($node->registerMethod)->toBe(RegisterMethod::Unspecified);
});

test('go zero timestamps are treated as not set', function () {
    Http::fake(['headscale.test/api/v1/node/7' => Http::response(['node' => nodePayload(['expiry' => '0001-01-01T00:00:00Z'])])]);

    expect($this->client->getNode('7')->expiry)->toBeNull();
});

test('the unfiltered node list is cached briefly', function () {
    Http::fake(['headscale.test/api/v1/node' => Http::response(['nodes' => [nodePayload()]])]);

    $this->client->listNodes();
    $this->client->listNodes();

    Http::assertSentCount(1);

    $this->travel(6)->seconds();

    $this->client->listNodes();

    Http::assertSentCount(2);
});

test('a mutation drops the cached lists so the next read is fresh', function () {
    Http::fake([
        'headscale.test/api/v1/node' => Http::sequence()
            ->push(['nodes' => [nodePayload(['givenName' => 'old'])]])
            ->push(['nodes' => [nodePayload(['givenName' => 'new'])]]),
        'headscale.test/api/v1/node/7/rename/new' => Http::response(['node' => nodePayload(['givenName' => 'new'])]),
    ]);

    $this->client->listNodes();
    $this->client->renameNode('7', 'new');

    expect($this->client->listNodes()[0]->givenName)->toBe('new');
});

test('keys are never written to the cache store', function () {
    Http::fake(['headscale.test/api/v1/preauthkey' => Http::response(['preAuthKeys' => [['id' => '1', 'key' => 'hskey-auth-secret']]])]);

    $this->client->listPreAuthKeys();
    $this->client->listPreAuthKeys();

    Http::assertSentCount(2);
    expect(serialize(Cache::getStore()))->not->toContain('hskey-auth-secret');
});

test('reads retry a gateway error once', function () {
    Sleep::fake();

    Http::fake(['headscale.test/api/v1/policy' => Http::sequence()
        ->push('Bad Gateway', 502)
        ->push(['policy' => '{}'])]);

    expect($this->client->getPolicy()->policy)->toBe('{}');

    Http::assertSentCount(2);
});

test('reads do not retry an error from headscale itself', function () {
    Http::fake(['headscale.test/api/v1/policy' => Http::response(headscaleFixture('policy-unreadable-error'), 500)]);

    expect(fn () => $this->client->getPolicy())->toThrow(HeadscaleException::class);

    Http::assertSentCount(1);
});

test('reads do not retry a client error', function () {
    Http::fake(['headscale.test/api/v1/node/7' => Http::response(['code' => 5, 'message' => 'node not found'], 404)]);

    expect(fn () => $this->client->getNode('7'))->toThrow(HeadscaleException::class);

    Http::assertSentCount(1);
});

test('mutations are never retried', function () {
    Http::fake(['headscale.test/api/v1/apikey' => Http::response('Bad Gateway', 502)]);

    expect(fn () => $this->client->createApiKey())->toThrow(HeadscaleException::class);

    Http::assertSentCount(1);
});

test('an rpc status becomes a typed exception', function () {
    Http::fake(['headscale.test/api/v1/node/7/tags' => Http::response(['code' => 3, 'message' => 'invalid tag', 'details' => []], 400)]);

    try {
        $this->client->setTags('7', ['nope']);

        $this->fail('Expected a HeadscaleException.');
    } catch (HeadscaleException $exception) {
        expect($exception->status)->toBe(GrpcStatus::InvalidArgument)
            ->and($exception->httpStatus)->toBe(400)
            ->and($exception->userMessage())->toBe('Invalid tag');
    }
});

test('a rejected api key is reported without a gRPC body', function () {
    Http::fake(['headscale.test/api/v1/health' => Http::response('Unauthorized', 401)]);

    try {
        $this->client->health();

        $this->fail('Expected a HeadscaleException.');
    } catch (HeadscaleException $exception) {
        expect($exception->status)->toBe(GrpcStatus::Unauthenticated)
            ->and($exception->userMessage())->toBe('Headscale rejected the API key. Check HEADSCALE_API_KEY.');
    }
});

test('a connection failure becomes an unavailable exception', function () {
    Sleep::fake();

    Http::fake(['headscale.test/api/v1/health' => Http::failedConnection()]);

    try {
        $this->client->health();

        $this->fail('Expected a HeadscaleException.');
    } catch (HeadscaleException $exception) {
        expect($exception->status)->toBe(GrpcStatus::Unavailable)
            ->and($exception->userMessage())->toBe('Headscale is unavailable right now.');
    }
});

test('a captured node list hydrates', function () {
    Http::fake(['headscale.test/api/v1/node' => Http::response(headscaleFixture('nodes'))]);

    $nodes = $this->client->listNodes();

    expect($nodes)->toHaveCount(4)
        ->and($nodes[0]->id)->toBe('71')
        ->and($nodes[0]->name)->toBe('Alex’s MacBook Air')
        ->and($nodes[0]->givenName)->toBe('alexs-macbook-air')
        ->and($nodes[0]->ipAddresses)->toBe(['100.64.77.71'])
        ->and($nodes[0]->expiry)->toBeNull()
        ->and($nodes[0]->preAuthKey)->toBeNull()
        ->and($nodes[0]->registerMethod)->toBe(RegisterMethod::Cli)
        ->and($nodes[0]->user->name)->toBe('alex')
        ->and($nodes[3]->online)->toBeFalse();
});

test('a captured user list hydrates', function () {
    Http::fake(['headscale.test/api/v1/user' => Http::response(headscaleFixture('users'))]);

    $users = $this->client->listUsers();

    expect($users)->toHaveCount(1)
        ->and($users[0]->email)->toBe('')
        ->and($users[0]->provider)->toBe('');
});

test('a captured api key list hydrates', function () {
    Http::fake(['headscale.test/api/v1/apikey' => Http::response(headscaleFixture('api-keys'))]);

    $key = $this->client->listApiKeys()[0];

    expect($key->prefix)->toBe('hskey-api-abcdefghijkl-***')
        ->and($key->lastSeen)->toBeNull();
});

test('a captured not found error is reported in plain language', function () {
    Http::fake(['headscale.test/api/v1/node/999' => Http::response(headscaleFixture('node-not-found-error'), 404)]);

    try {
        $this->client->getNode('999');

        $this->fail('Expected a HeadscaleException.');
    } catch (HeadscaleException $exception) {
        expect($exception->status)->toBe(GrpcStatus::NotFound)
            ->and($exception->userMessage())->toBe('That item no longer exists on headscale.');
    }
});

test('filtering nodes by an unknown user is an error, not an empty list', function () {
    Http::fake(['headscale.test/api/v1/node?user=nobody' => Http::response(headscaleFixture('unknown-user-filter-error'), 500)]);

    try {
        $this->client->listNodes('nobody');

        $this->fail('Expected a HeadscaleException.');
    } catch (HeadscaleException $exception) {
        expect($exception->status)->toBe(GrpcStatus::Unknown)
            ->and($exception->userMessage())->toBe('User not found');
    }
});

test('an unreadable policy keeps the reason headscale gave', function () {
    Http::fake(['headscale.test/api/v1/policy' => Http::response(headscaleFixture('policy-unreadable-error'), 500)]);

    try {
        $this->client->getPolicy();

        $this->fail('Expected a HeadscaleException.');
    } catch (HeadscaleException $exception) {
        expect($exception->status)->toBe(GrpcStatus::Unknown)
            ->and($exception->getMessage())->toContain('reading policy from path');
    }
});
