<?php

namespace App\Services\Headscale;

use App\Data\Headscale\ApiKeyData;
use App\Data\Headscale\AttentionItemData;
use App\Data\Headscale\NodeData;
use App\Data\Headscale\PreAuthKeyData;
use App\Data\Headscale\TailnetCountsData;
use App\Data\Headscale\TailnetOverviewData;
use App\Enums\AttentionKind;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class TailnetOverview
{
    private const int DEFAULT_DAYS = 7;

    public function __construct(
        private readonly HeadscaleClient $headscale,
        private readonly ConfiguredApiKey $configuredKey,
    ) {}

    /**
     * Count what is on the tailnet and list what needs attention, looking the
     * given number of days ahead for anything about to expire.
     */
    public function load(int $days = self::DEFAULT_DAYS): TailnetOverviewData
    {
        $nodes = collect($this->headscale->listNodes());
        $users = $this->headscale->listUsers();
        $preAuthKeys = collect($this->headscale->listPreAuthKeys())->filter(fn (PreAuthKeyData $key): bool => $key->isUsable);
        $apiKeys = collect($this->headscale->listApiKeys())->filter(fn (ApiKeyData $key): bool => ! self::hasExpired($key->expiration));

        return new TailnetOverviewData(
            new TailnetCountsData(
                totalNodes: $nodes->count(),
                onlineNodes: $nodes->where('online', true)->count(),
                offlineNodes: $nodes->where('online', false)->count(),
                exitNodes: $nodes->where('isExitNode', true)->count(),
                subnetRouters: $nodes->where('isSubnetRouter', true)->count(),
                users: count($users),
                activePreAuthKeys: $preAuthKeys->count(),
                activeApiKeys: $apiKeys->count(),
                pendingRoutes: $nodes->sum(fn (NodeData $node): int => count($node->pendingRoutes)),
            ),
            array_values($this->pendingRoutes($nodes)
                ->merge($this->expiringNodes($nodes, $days))
                ->merge($this->expiringApiKeys($apiKeys, $days))
                ->merge($this->expiringPreAuthKeys($preAuthKeys, $days))
                ->merge($this->staleNodes($nodes))
                ->all()),
        );
    }

    /**
     * @param  Collection<int, NodeData>  $nodes
     * @return Collection<int, AttentionItemData>
     */
    private function pendingRoutes(Collection $nodes): Collection
    {
        return $nodes->flatMap(fn (NodeData $node): array => array_map(
            fn (string $route): AttentionItemData => new AttentionItemData(
                AttentionKind::PendingRoute,
                self::nameOf($node),
                $route,
                $node->id,
            ),
            $node->pendingRoutes,
        ))->values();
    }

    /**
     * @param  Collection<int, NodeData>  $nodes
     * @return Collection<int, AttentionItemData>
     */
    private function expiringNodes(Collection $nodes, int $days): Collection
    {
        return $nodes
            ->filter(fn (NodeData $node): bool => self::expiresWithin($node->expiry, $days))
            ->map(fn (NodeData $node): AttentionItemData => new AttentionItemData(
                AttentionKind::ExpiringNode,
                self::nameOf($node),
                targetId: $node->id,
                at: $node->expiry,
            ))
            ->values();
    }

    /**
     * @param  Collection<int, ApiKeyData>  $keys
     * @return Collection<int, AttentionItemData>
     */
    private function expiringApiKeys(Collection $keys, int $days): Collection
    {
        return $keys
            ->filter(fn (ApiKeyData $key): bool => self::expiresWithin($key->expiration, $days))
            ->map(fn (ApiKeyData $key): AttentionItemData => new AttentionItemData(
                AttentionKind::ExpiringApiKey,
                $key->prefix,
                $this->configuredKey->matches($key) ? 'This app stops working when this key expires.' : null,
                $key->id,
                $key->expiration,
            ))
            ->values();
    }

    /**
     * @param  Collection<int, PreAuthKeyData>  $keys
     * @return Collection<int, AttentionItemData>
     */
    private function expiringPreAuthKeys(Collection $keys, int $days): Collection
    {
        return $keys
            ->filter(fn (PreAuthKeyData $key): bool => self::expiresWithin($key->expiration, $days))
            ->map(fn (PreAuthKeyData $key): AttentionItemData => new AttentionItemData(
                AttentionKind::ExpiringPreAuthKey,
                $key->key,
                $key->user?->name,
                $key->id,
                $key->expiration,
            ))
            ->values();
    }

    /**
     * @param  Collection<int, NodeData>  $nodes
     * @return Collection<int, AttentionItemData>
     */
    private function staleNodes(Collection $nodes): Collection
    {
        return $nodes
            ->filter(fn (NodeData $node): bool => $node->isStale)
            ->map(fn (NodeData $node): AttentionItemData => new AttentionItemData(
                AttentionKind::StaleNode,
                self::nameOf($node),
                targetId: $node->id,
                at: $node->lastSeen,
            ))
            ->values();
    }

    private static function nameOf(NodeData $node): string
    {
        return $node->givenName !== '' ? $node->givenName : $node->name;
    }

    private static function hasExpired(?string $expiration): bool
    {
        return $expiration !== null && CarbonImmutable::parse($expiration)->isPast();
    }

    private static function expiresWithin(?string $expiration, int $days): bool
    {
        return $expiration !== null
            && ! self::hasExpired($expiration)
            && CarbonImmutable::parse($expiration)->lessThan(now()->addDays($days));
    }
}
