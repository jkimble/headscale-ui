<?php

namespace App\Services\Headscale;

use App\Data\Headscale\NodeData;
use App\Data\Headscale\PolicySelectorData;
use App\Data\Headscale\UserData;
use App\Enums\PolicySelectorKind;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Works out which devices a policy selector covers, following the rules in
 * headscale's policy v2 alias resolution.
 *
 * This is this app's own reading of the policy. Headscale has no endpoint that
 * answers the same question, so the result is an explanation, not a guarantee.
 */
class PolicySelectorResolver
{
    private const array AUTOGROUP_DESCRIPTIONS = [
        'autogroup:member' => 'Every device owned by a user',
        'autogroup:tagged' => 'Every tagged device',
        'autogroup:self' => "Each user's own devices",
        'autogroup:internet' => 'The internet, through an exit node',
        'autogroup:danger-all' => 'Every address, including outside the tailnet',
    ];

    /**
     * @param  array<array-key, mixed>  $policy
     * @param  list<NodeData>  $nodes
     * @param  list<UserData>  $users
     */
    public function __construct(
        private readonly array $policy,
        private readonly array $nodes,
        private readonly array $users,
    ) {}

    /**
     * Resolve a selector, checking the same forms in the same order as headscale.
     */
    public function resolve(string $selector): PolicySelectorData
    {
        $value = trim($selector);

        return match (true) {
            self::isAddress($value) => $this->resolveAddress($value, PolicySelectorKind::Address),
            $value === '*' => new PolicySelectorData($value, PolicySelectorKind::Wildcard, 'Every device', $this->nodeIds($this->nodes)),
            str_contains($value, '@') => $this->resolveUser($value),
            str_starts_with($value, 'group:') => $this->resolveGroup($value),
            str_starts_with($value, 'tag:') => $this->resolveTag($value),
            str_starts_with($value, 'autogroup:') => $this->resolveAutoGroup($value),
            default => $this->resolveHost($value),
        };
    }

    /**
     * Whether a user selector names a user headscale knows about. Headscale
     * accepts unknown names, because a policy may name users before they exist.
     */
    public function userExists(string $selector): bool
    {
        return $this->findUser($selector) !== null;
    }

    /**
     * Whether a selector matches no device and no approved subnet route.
     */
    public function coversNothing(PolicySelectorData $selector): bool
    {
        return $selector->nodeIds === [] && $selector->routedByNodeIds === [];
    }

    private function resolveUser(string $value): PolicySelectorData
    {
        $user = $this->findUser($value);

        $nodes = $user === null ? [] : array_filter(
            $this->nodes,
            fn (NodeData $node): bool => $node->tags === [] && $node->user?->id === $user->id,
        );

        return new PolicySelectorData($value, PolicySelectorKind::User, nodeIds: $this->nodeIds($nodes));
    }

    /**
     * A provider identifier wins outright. Otherwise exactly one user must match
     * by email or name, because headscale treats several matches as no match.
     */
    private function findUser(string $selector): ?UserData
    {
        $token = str_ends_with($selector, '@') ? substr($selector, 0, -1) : $selector;

        foreach ($this->users as $user) {
            if ($user->providerId !== '' && $user->providerId === $token) {
                return $user;
            }
        }

        $matches = array_filter(
            $this->users,
            fn (UserData $user): bool => $user->email === $token || $user->name === $token,
        );

        return count($matches) === 1 ? reset($matches) : null;
    }

    private function resolveGroup(string $value): PolicySelectorData
    {
        $groups = is_array($this->policy['groups'] ?? null) ? $this->policy['groups'] : [];

        $nodeIds = collect(self::strings($groups[$value] ?? []))
            ->flatMap(fn (string $member): array => $this->resolveUser($member)->nodeIds)
            ->unique()
            ->all();

        return new PolicySelectorData($value, PolicySelectorKind::Group, nodeIds: array_values($nodeIds));
    }

    private function resolveTag(string $value): PolicySelectorData
    {
        $nodes = array_filter($this->nodes, fn (NodeData $node): bool => in_array($value, $node->tags, true));

        return new PolicySelectorData($value, PolicySelectorKind::Tag, nodeIds: $this->nodeIds($nodes));
    }

    private function resolveAutoGroup(string $value): PolicySelectorData
    {
        $nodes = match ($value) {
            'autogroup:member' => array_filter($this->nodes, fn (NodeData $node): bool => $node->tags === []),
            'autogroup:tagged' => array_filter($this->nodes, fn (NodeData $node): bool => $node->tags !== []),
            'autogroup:danger-all' => $this->nodes,
            default => [],
        };

        return new PolicySelectorData(
            $value,
            PolicySelectorKind::AutoGroup,
            self::AUTOGROUP_DESCRIPTIONS[$value] ?? null,
            $this->nodeIds($nodes),
            $value === 'autogroup:internet' ? $this->exitNodeIds() : [],
        );
    }

    private function resolveHost(string $value): PolicySelectorData
    {
        $hosts = is_array($this->policy['hosts'] ?? null) ? $this->policy['hosts'] : [];
        $address = $hosts[$value] ?? null;

        if (! is_string($address)) {
            return new PolicySelectorData($value, PolicySelectorKind::Host);
        }

        $resolved = $this->resolveAddress($address, PolicySelectorKind::Host);

        return new PolicySelectorData(
            $value,
            PolicySelectorKind::Host,
            $address,
            $resolved->nodeIds,
            $resolved->routedByNodeIds,
        );
    }

    private function resolveAddress(string $address, PolicySelectorKind $kind): PolicySelectorData
    {
        $nodes = array_filter(
            $this->nodes,
            fn (NodeData $node): bool => array_any(
                $node->ipAddresses,
                fn (string $nodeAddress): bool => IpUtils::checkIp($nodeAddress, $address),
            ),
        );

        $routers = array_filter(
            $this->nodes,
            fn (NodeData $node): bool => array_any(
                array_diff($node->approvedRoutes, NodeData::EXIT_ROUTES),
                fn (string $route): bool => self::overlaps($address, $route),
            ),
        );

        return new PolicySelectorData($address, $kind, nodeIds: $this->nodeIds($nodes), routedByNodeIds: $this->nodeIds($routers));
    }

    /**
     * @return list<string>
     */
    private function exitNodeIds(): array
    {
        return $this->nodeIds(array_filter(
            $this->nodes,
            fn (NodeData $node): bool => array_intersect($node->approvedRoutes, NodeData::EXIT_ROUTES) !== [],
        ));
    }

    /**
     * @param  array<array-key, NodeData>  $nodes
     * @return list<string>
     */
    private function nodeIds(array $nodes): array
    {
        return array_values(array_map(fn (NodeData $node): string => $node->id, $nodes));
    }

    private static function overlaps(string $first, string $second): bool
    {
        return IpUtils::checkIp(strtok($second, '/') ?: '', $first)
            || IpUtils::checkIp(strtok($first, '/') ?: '', $second);
    }

    private static function isAddress(string $value): bool
    {
        $parts = explode('/', $value, 2);

        return filter_var($parts[0], FILTER_VALIDATE_IP) !== false
            && (! isset($parts[1]) || ctype_digit($parts[1]));
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $values): array
    {
        return is_array($values) ? array_values(array_filter($values, is_string(...))) : [];
    }
}
