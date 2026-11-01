<?php

namespace App\Services\Headscale;

use App\Data\Headscale\ExitNodeData;
use App\Data\Headscale\NodeData;
use App\Data\Headscale\RouteEntryData;
use App\Data\Headscale\RouteOverviewData;

/**
 * Works out which routes need attention across all nodes, and changes approvals.
 *
 * Headscale replaces a node's approved routes as a whole, so every change reads
 * the node fresh first. Acting on what a page last showed could silently drop a
 * route approved elsewhere in the meantime.
 */
class RouteApprovals
{
    public function __construct(private readonly HeadscaleClient $headscale) {}

    public function overview(): RouteOverviewData
    {
        $pending = [];
        $approved = [];
        $exitNodes = [];

        foreach ($this->headscale->listNodes() as $node) {
            foreach (array_diff($node->pendingRoutes, NodeData::EXIT_ROUTES) as $route) {
                $pending[] = $this->entry($node, $route);
            }

            foreach (array_diff($node->approvedRoutes, NodeData::EXIT_ROUTES) as $route) {
                $approved[] = $this->entry($node, $route);
            }

            if ($node->isExitNode || array_intersect($node->approvedRoutes, NodeData::EXIT_ROUTES) !== []) {
                $exitNodes[] = $this->exitNode($node);
            }
        }

        return new RouteOverviewData($pending, $approved, $exitNodes);
    }

    public function approve(string $nodeId, string $route): void
    {
        $node = $this->headscale->getNode($nodeId);

        $this->headscale->setApprovedRoutes($nodeId, self::mergeApproved($node, [$route]));
    }

    public function revoke(string $nodeId, string $route): void
    {
        $node = $this->headscale->getNode($nodeId);

        $this->headscale->setApprovedRoutes($nodeId, array_values(array_diff($node->approvedRoutes, [$route])));
    }

    /**
     * Turn a node's exit routes on or off together, leaving its other routes alone.
     */
    public function setExitNode(string $nodeId, bool $enabled): void
    {
        $node = $this->headscale->getNode($nodeId);

        $otherRoutes = array_values(array_diff($node->approvedRoutes, NodeData::EXIT_ROUTES));
        $exitRoutes = array_values(array_intersect($node->availableRoutes, NodeData::EXIT_ROUTES));

        $this->headscale->setApprovedRoutes($nodeId, $enabled ? [...$otherRoutes, ...$exitRoutes] : $otherRoutes);
    }

    /**
     * Build a node's complete approved list with the given routes added.
     *
     * @param  list<string>  $routes
     * @return list<string>
     */
    public static function mergeApproved(NodeData $node, array $routes): array
    {
        return array_values(array_unique([...$node->approvedRoutes, ...$routes]));
    }

    private function entry(NodeData $node, string $route): RouteEntryData
    {
        return new RouteEntryData(
            nodeId: $node->id,
            nodeName: $node->givenName ?: $node->name,
            ownerName: $node->user?->name,
            online: $node->online,
            route: $route,
            isAdvertised: in_array($route, $node->availableRoutes, true),
        );
    }

    private function exitNode(NodeData $node): ExitNodeData
    {
        $advertised = array_values(array_intersect($node->availableRoutes, NodeData::EXIT_ROUTES));
        $approved = array_intersect($node->approvedRoutes, NodeData::EXIT_ROUTES);

        return new ExitNodeData(
            nodeId: $node->id,
            nodeName: $node->givenName ?: $node->name,
            ownerName: $node->user?->name,
            online: $node->online,
            enabled: $approved !== [] && array_diff($advertised, $approved) === [],
            routes: $advertised,
        );
    }
}
