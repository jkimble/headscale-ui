<?php

use App\Data\Headscale\AccessMatrixCellData;
use App\Data\Headscale\NodeData;
use App\Data\Headscale\PolicyAnalysisData;
use App\Data\Headscale\UserData;
use App\Services\Headscale\PolicyAnalyzer;

/**
 * Analyze a policy against a small tailnet: two people, plus a tagged server
 * with a subnet route and an exit route.
 *
 * @param  array<array-key, mixed>  $policy
 */
function analyzePolicy(array $policy): PolicyAnalysisData
{
    $alice = userPayload(['id' => '1', 'name' => 'alice', 'email' => 'alice@example.com']);
    $bob = userPayload(['id' => '2', 'name' => 'bob', 'email' => 'bob@example.com', 'providerId' => 'https://sso.example.com/bob']);

    $nodes = [
        nodePayload(['id' => '1', 'name' => 'laptop', 'givenName' => 'laptop', 'user' => $alice, 'ipAddresses' => ['100.64.0.11']]),
        nodePayload(['id' => '2', 'name' => 'phone', 'givenName' => 'phone', 'user' => $alice, 'ipAddresses' => ['100.64.0.12']]),
        nodePayload(['id' => '3', 'name' => 'tablet', 'givenName' => 'tablet', 'user' => $bob, 'ipAddresses' => ['100.64.0.13', 'fd7a:115c:a1e0::3']]),
        nodePayload([
            'id' => '4',
            'name' => 'server',
            'givenName' => 'server',
            'user' => $alice,
            'tags' => ['tag:server'],
            'ipAddresses' => ['100.64.0.14'],
            'availableRoutes' => ['192.168.50.0/24', '0.0.0.0/0'],
            'approvedRoutes' => ['192.168.50.0/24', '0.0.0.0/0'],
        ]),
    ];

    return app(PolicyAnalyzer::class)->analyze(
        (string) json_encode($policy),
        array_map(NodeData::from(...), $nodes),
        array_map(UserData::from(...), [$alice, $bob]),
    );
}

/**
 * List the ports a matrix allows from one device to another.
 *
 * @return list<string>|null
 */
function portsBetween(PolicyAnalysisData $analysis, string $sourceId, string $destinationId): ?array
{
    $cell = array_find(
        $analysis->matrix->cells,
        fn (AccessMatrixCellData $cell): bool => $cell->sourceId === $sourceId && $cell->destinationId === $destinationId,
    );

    return $cell?->ports;
}

/**
 * @param  list<string>  $src
 * @param  list<string>  $dst
 * @param  list<string>  $ip
 * @return array<string, list<string>>
 */
function allowGrant(array $src, array $dst, array $ip = ['*']): array
{
    return ['src' => $src, 'dst' => $dst, 'ip' => $ip];
}

test('selectors resolve to the devices headscale would match', function (string $selector, array $nodeIds) {
    $analysis = analyzePolicy([
        'groups' => ['group:people' => ['alice@', 'bob@']],
        'hosts' => ['tablet-host' => '100.64.0.13/32'],
        'grants' => [allowGrant([$selector], ['*'])],
    ]);

    expect($analysis->rules[0]->sources[0]->nodeIds)->toBe($nodeIds);
})->with([
    'a user, without their tagged devices' => ['alice@', ['1', '2']],
    'a user by email' => ['alice@example.com', ['1', '2']],
    'a user by provider identifier' => ['https://sso.example.com/bob@', ['3']],
    'a group' => ['group:people', ['1', '2', '3']],
    'a tag' => ['tag:server', ['4']],
    'a host' => ['tablet-host', ['3']],
    'an address' => ['100.64.0.12', ['2']],
    'a subnet of the tailnet' => ['100.64.0.12/31', ['2', '3']],
    'an ipv6 address' => ['fd7a:115c:a1e0::3', ['3']],
    'everything' => ['*', ['1', '2', '3', '4']],
    'all untagged devices' => ['autogroup:member', ['1', '2', '3']],
    'all tagged devices' => ['autogroup:tagged', ['4']],
]);

test('rules only allow the ports they name and the access adds up', function () {
    $analysis = analyzePolicy([
        'groups' => ['group:admins' => ['alice@']],
        'hosts' => ['media' => '100.64.0.11/32'],
        'grants' => [
            allowGrant(['group:admins'], ['*']),
            allowGrant(['autogroup:member'], ['media'], ['32400', 'tcp:3000']),
            allowGrant(['autogroup:member'], ['media'], ['8080']),
        ],
    ]);

    expect(portsBetween($analysis, '2', '4'))->toBe(['*'])
        ->and(portsBetween($analysis, '3', '1'))->toBe(['32400', 'tcp:3000', '8080'])
        ->and(portsBetween($analysis, '3', '4'))->toBeNull()
        ->and(portsBetween($analysis, '3', '2'))->toBeNull();

    $cell = array_find($analysis->matrix->cells, fn (AccessMatrixCellData $cell): bool => $cell->sourceId === '3');

    expect($cell->ruleNumbers)->toBe([2, 3]);
});

test('autogroup:self only reaches the other devices of the same owner', function () {
    $analysis = analyzePolicy([
        'grants' => [allowGrant(['autogroup:member', 'tag:server'], ['autogroup:self'])],
    ]);

    expect(portsBetween($analysis, '1', '2'))->toBe(['*'])
        ->and(portsBetween($analysis, '2', '1'))->toBe(['*'])
        ->and(portsBetween($analysis, '1', '3'))->toBeNull()
        ->and(portsBetween($analysis, '1', '4'))->toBeNull()
        ->and(portsBetween($analysis, '4', '1'))->toBeNull();
});

test('acl destinations carry their own ports and protocol', function () {
    $analysis = analyzePolicy([
        'acls' => [
            ['action' => 'accept', 'src' => ['bob@'], 'proto' => 'tcp', 'dst' => ['tag:server:22,80-90', 'alice@:*', '[fd7a:115c:a1e0::3]:443']],
        ],
    ]);

    $destinations = $analysis->rules[0]->destinations;

    expect($destinations[0]->selector->value)->toBe('tag:server')
        ->and($destinations[0]->ports)->toBe(['tcp:22', 'tcp:80-90'])
        ->and($destinations[1]->selector->nodeIds)->toBe(['1', '2'])
        ->and($destinations[1]->ports)->toBe(['tcp:*'])
        ->and($destinations[2]->selector->nodeIds)->toBe(['3'])
        ->and(portsBetween($analysis, '3', '4'))->toBe(['tcp:22', 'tcp:80-90']);
});

test('a wildcard port covers every other port on the same pair', function () {
    $analysis = analyzePolicy([
        'acls' => [
            ['action' => 'accept', 'src' => ['bob@'], 'dst' => ['tag:server:22']],
            ['action' => 'accept', 'src' => ['bob@'], 'dst' => ['*:*']],
        ],
    ]);

    expect(portsBetween($analysis, '3', '4'))->toBe(['*']);
});

test('a policy with neither acls nor grants allows everything', function () {
    $analysis = analyzePolicy(['groups' => ['group:people' => ['alice@']]]);

    expect($analysis->matrix->allowsEverything)->toBeTrue()
        ->and($analysis->matrix->cells)->toHaveCount(12)
        ->and(portsBetween($analysis, '3', '4'))->toBe(['*']);
});

test('the default policy allows everything even though it holds only a comment', function () {
    $node = NodeData::from(nodePayload(['id' => '1']));
    $other = NodeData::from(nodePayload(['id' => '2']));

    $analysis = app(PolicyAnalyzer::class)->analyze(
        "{\n  // Headscale's default. With no acls or grants, every device can reach every other device.\n}\n",
        [$node, $other],
        [],
    );

    expect($analysis->matrix->allowsEverything)->toBeTrue()
        ->and(portsBetween($analysis, '1', '2'))->toBe(['*'])
        ->and($analysis->rules)->toBe([]);
});

test('an empty rule list allows nothing', function (string $section) {
    $analysis = analyzePolicy([$section => []]);

    expect($analysis->matrix->allowsEverything)->toBeFalse()
        ->and($analysis->matrix->cells)->toBe([]);
})->with(['acls', 'grants']);

test('rules that do not open network ports stay out of the matrix', function (array $grant) {
    $analysis = analyzePolicy(['grants' => [$grant]]);

    expect($analysis->rules)->toHaveCount(1)
        ->and($analysis->matrix->cells)->toBe([]);
})->with([
    'an app capability' => [['src' => ['*'], 'dst' => ['*'], 'app' => ['example.com/cap' => [['read' => true]]]]],
    'traffic steered through a router' => [['src' => ['*'], 'dst' => ['192.168.50.0/24'], 'ip' => ['*'], 'via' => ['tag:server']]],
]);

test('a subnet behind a router and the internet name what carries them', function () {
    $analysis = analyzePolicy([
        'hosts' => ['lan' => '192.168.50.0/24', 'printer' => '192.168.50.9/32'],
        'grants' => [allowGrant(['*'], ['lan', 'printer', 'autogroup:internet'])],
    ]);

    $destinations = $analysis->rules[0]->destinations;

    expect($destinations[0]->selector->routedByNodeIds)->toBe(['4'])
        ->and($destinations[1]->selector->routedByNodeIds)->toBe(['4'])
        ->and($destinations[2]->selector->routedByNodeIds)->toBe(['4'])
        ->and($analysis->warnings)->toBe([]);
});

test('names headscale accepts but that match nothing are flagged', function () {
    $analysis = analyzePolicy([
        'groups' => ['group:people' => ['alcie@']],
        'hosts' => ['old-server' => '100.64.0.99/32'],
        'tagOwners' => ['tag:server' => ['nobody@']],
        'grants' => [allowGrant(['alice@'], ['*'])],
    ]);

    expect($analysis->warnings)->toBe([
        "alcie@ doesn't match any headscale user, so it gives no access.",
        "nobody@ doesn't match any headscale user, so it gives no access.",
        "Host old-server (100.64.0.99/32) doesn't match any device or approved route.",
    ]);
});

test('a name two users share matches neither, as it does in headscale', function () {
    $user = userPayload(['id' => '1', 'name' => 'sam']);
    $twin = userPayload(['id' => '2', 'name' => 'sam']);

    $analysis = app(PolicyAnalyzer::class)->analyze(
        '{"grants": [{"src": ["sam@"], "dst": ["*"], "ip": ["*"]}]}',
        [NodeData::from(nodePayload(['user' => $user]))],
        [UserData::from($user), UserData::from($twin)],
    );

    expect($analysis->rules[0]->sources[0]->nodeIds)->toBe([]);
});

test('the supporting sections are resolved too', function () {
    $analysis = analyzePolicy([
        'groups' => ['group:people' => ['alice@', 'bob@']],
        'tagOwners' => ['tag:server' => ['group:people']],
        'hosts' => ['lan' => '192.168.50.0/24'],
        'ssh' => [['action' => 'accept', 'src' => ['autogroup:member'], 'dst' => ['tag:server'], 'users' => ['root']]],
        'autoApprovers' => ['routes' => []],
    ]);

    expect($analysis->groups[0]->members)->toHaveCount(2)
        ->and($analysis->groups[0]->members[1]->nodeIds)->toBe(['3'])
        ->and($analysis->tagOwners[0]->tag->nodeIds)->toBe(['4'])
        ->and($analysis->tagOwners[0]->owners[0]->nodeIds)->toBe(['1', '2', '3'])
        ->and($analysis->hosts[0]->address)->toBe('192.168.50.0/24')
        ->and($analysis->ssh[0]->destinations[0]->nodeIds)->toBe(['4'])
        ->and($analysis->ssh[0]->users)->toBe(['root'])
        ->and($analysis->otherSections)->toBe(['autoApprovers']);
});

test('comments and trailing commas are understood', function () {
    $analysis = app(PolicyAnalyzer::class)->analyze(
        <<<'HUJSON'
        {
          // Everyone
          "grants": [
            {"src": ["*"], "dst": ["*"], "ip": ["*"],},
          ],
        }
        HUJSON,
        [],
        [],
    );

    expect($analysis->rules)->toHaveCount(1);
});
