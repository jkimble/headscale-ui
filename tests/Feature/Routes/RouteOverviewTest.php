<?php

use App\Data\Headscale\RouteOverviewData;
use App\Services\Headscale\HttpHeadscaleClient;
use App\Services\Headscale\RouteApprovals;
use Illuminate\Support\Facades\Http;

/**
 * Build the overview for the given node payloads.
 *
 * @param  list<array<string, mixed>>  $nodes
 */
function routeOverview(array $nodes): RouteOverviewData
{
    Http::fake(['headscale.test/api/v1/node' => Http::response(['nodes' => $nodes])]);

    return (new RouteApprovals(new HttpHeadscaleClient('https://headscale.test', 'test-api-key')))->overview();
}

test('pending routes are those available but not approved, across every node', function () {
    $overview = routeOverview([
        nodePayload(['id' => '1', 'givenName' => 'one', 'availableRoutes' => ['10.0.0.0/24', '10.0.1.0/24'], 'approvedRoutes' => ['10.0.0.0/24']]),
        nodePayload(['id' => '2', 'givenName' => 'two', 'availableRoutes' => ['10.0.2.0/24']]),
    ]);

    expect(collect($overview->pending)->map(fn ($entry) => [$entry->nodeName, $entry->route])->all())
        ->toBe([['one', '10.0.1.0/24'], ['two', '10.0.2.0/24']]);
});

test('exit routes stay out of the pending and approved lists', function () {
    $overview = routeOverview([
        nodePayload(['availableRoutes' => ['0.0.0.0/0', '::/0', '10.0.0.0/24'], 'approvedRoutes' => ['0.0.0.0/0', '::/0']]),
    ]);

    expect(collect($overview->pending)->pluck('route')->all())->toBe(['10.0.0.0/24'])
        ->and($overview->approved)->toBe([]);
});

test('approved routes show whether the node still advertises them', function () {
    $overview = routeOverview([
        nodePayload(['availableRoutes' => ['10.0.0.0/24'], 'approvedRoutes' => ['10.0.0.0/24', '10.9.0.0/24']]),
    ]);

    expect(collect($overview->approved)->pluck('isAdvertised', 'route')->all())
        ->toBe(['10.0.0.0/24' => true, '10.9.0.0/24' => false]);
});

test('an exit node is on only when every route it advertises is approved', function (array $advertised, array $approved, bool $enabled) {
    $overview = routeOverview([nodePayload(['availableRoutes' => $advertised, 'approvedRoutes' => $approved])]);

    expect($overview->exitNodes)->toHaveCount(1)
        ->and($overview->exitNodes[0]->enabled)->toBe($enabled);
})->with([
    'none approved' => [['0.0.0.0/0', '::/0'], [], false],
    'half approved' => [['0.0.0.0/0', '::/0'], ['0.0.0.0/0'], false],
    'all approved' => [['0.0.0.0/0', '::/0'], ['0.0.0.0/0', '::/0'], true],
    'ipv4 only' => [['0.0.0.0/0'], ['0.0.0.0/0'], true],
]);

test('a node with an approved exit route it stopped advertising can still be turned off', function () {
    $overview = routeOverview([nodePayload(['availableRoutes' => [], 'approvedRoutes' => ['0.0.0.0/0']])]);

    expect($overview->exitNodes)->toHaveCount(1)
        ->and($overview->exitNodes[0]->enabled)->toBeTrue();
});

test('ordinary nodes appear nowhere', function () {
    $overview = routeOverview([nodePayload()]);

    expect($overview->pending)->toBe([])
        ->and($overview->approved)->toBe([])
        ->and($overview->exitNodes)->toBe([]);
});
