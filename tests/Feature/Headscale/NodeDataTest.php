<?php

use App\Data\Headscale\NodeData;
use App\Enums\NodeExpiryStatus;

test('nodes advertising a default route are exit nodes', function (array $routes) {
    $node = NodeData::from(nodePayload(['availableRoutes' => $routes]));

    expect($node->isExitNode)->toBeTrue()
        ->and($node->isSubnetRouter)->toBeFalse();
})->with([
    'ipv4' => [['0.0.0.0/0']],
    'ipv6' => [['::/0']],
    'both' => [['0.0.0.0/0', '::/0']],
]);

test('nodes advertising other routes are subnet routers', function () {
    $node = NodeData::from(nodePayload(['availableRoutes' => ['10.0.0.0/24']]));

    expect($node->isSubnetRouter)->toBeTrue()
        ->and($node->isExitNode)->toBeFalse();
});

test('a node can be both an exit node and a subnet router', function () {
    $node = NodeData::from(nodePayload(['availableRoutes' => ['0.0.0.0/0', '10.0.0.0/24']]));

    expect($node->isExitNode)->toBeTrue()
        ->and($node->isSubnetRouter)->toBeTrue();
});

test('a node advertising nothing has no role', function () {
    $node = NodeData::from(nodePayload());

    expect($node->isExitNode)->toBeFalse()
        ->and($node->isSubnetRouter)->toBeFalse();
});

test('pending routes are those available but not approved', function () {
    $node = NodeData::from(nodePayload([
        'availableRoutes' => ['10.0.0.0/24', '10.0.1.0/24'],
        'approvedRoutes' => ['10.0.0.0/24', '172.16.0.0/24'],
    ]));

    expect($node->pendingRoutes)->toBe(['10.0.1.0/24']);
});

test('addresses split into ipv4 and ipv6', function (array $addresses, ?string $ipv4, ?string $ipv6) {
    $node = NodeData::from(nodePayload(['ipAddresses' => $addresses]));

    expect($node->ipv4)->toBe($ipv4)
        ->and($node->ipv6)->toBe($ipv6);
})->with([
    'dual stack' => [['100.64.0.1', 'fd7a::1'], '100.64.0.1', 'fd7a::1'],
    'ipv4 only' => [['100.64.0.1'], '100.64.0.1', null],
    'none' => [[], null, null],
]);

test('expiry falls into the right bucket', function (?string $offset, NodeExpiryStatus $status) {
    $this->freezeTime();

    $expiry = $offset === null ? null : now()->modify($offset)->toIso8601ZuluString();

    expect(NodeData::from(nodePayload(['expiry' => $expiry]))->expiryStatus)->toBe($status);
})->with([
    'no expiry' => [null, NodeExpiryStatus::Never],
    'already expired' => ['-1 minute', NodeExpiryStatus::Expired],
    'expires within a week' => ['+6 days', NodeExpiryStatus::ExpiringSoon],
    'expires later' => ['+8 days', NodeExpiryStatus::Active],
]);

test('nanosecond timestamps from the live server parse', function () {
    $this->travelTo('2026-11-01T00:00:00Z');

    $node = NodeData::from(nodePayload(['expiry' => '2026-11-03T18:46:07.611645447Z']));

    expect($node->expiryStatus)->toBe(NodeExpiryStatus::ExpiringSoon);
});

test('an offline node unseen for over 30 days is stale', function (bool $online, int $daysAgo, bool $isStale) {
    $node = NodeData::from(nodePayload([
        'online' => $online,
        'lastSeen' => now()->subDays($daysAgo)->toIso8601ZuluString(),
    ]));

    expect($node->isStale)->toBe($isStale);
})->with([
    'offline for 31 days' => [false, 31, true],
    'offline for 29 days' => [false, 29, false],
    'online, with an old last seen' => [true, 31, false],
]);

test('a node that has never been seen is not stale', function () {
    expect(NodeData::from(nodePayload(['online' => false, 'lastSeen' => null]))->isStale)->toBeFalse();
});
