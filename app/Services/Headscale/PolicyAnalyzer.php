<?php

namespace App\Services\Headscale;

use App\Data\Headscale\AccessMatrixCellData;
use App\Data\Headscale\AccessMatrixData;
use App\Data\Headscale\AccessMatrixNodeData;
use App\Data\Headscale\NodeData;
use App\Data\Headscale\PolicyAnalysisData;
use App\Data\Headscale\PolicyDestinationData;
use App\Data\Headscale\PolicyGroupData;
use App\Data\Headscale\PolicyHostData;
use App\Data\Headscale\PolicyRuleData;
use App\Data\Headscale\PolicySelectorData;
use App\Data\Headscale\PolicySshRuleData;
use App\Data\Headscale\PolicyTagOwnerData;
use App\Data\Headscale\UserData;
use App\Enums\PolicyRuleKind;
use App\Enums\PolicySelectorKind;
use JsonException;

/**
 * Explains a policy by resolving it against the real devices and users.
 *
 * The headscale API only stores and validates policy text, so everything here
 * is this app's own computation and is labelled that way in the UI.
 */
class PolicyAnalyzer
{
    private const string SELF = 'autogroup:self';

    private const array COVERED_SECTIONS = ['groups', 'tagOwners', 'hosts', 'acls', 'grants', 'ssh'];

    /**
     * @param  list<NodeData>  $nodes
     * @param  list<UserData>  $users
     *
     * @throws JsonException
     */
    public function analyze(string $body, array $nodes, array $users): PolicyAnalysisData
    {
        $policy = HuJson::decode($body);
        $resolver = new PolicySelectorResolver($policy, $nodes, $users);

        $rules = [...$this->aclRules($policy, $resolver), ...$this->grantRules($policy, $resolver)];
        $rules = array_map(function (PolicyRuleData $rule, int $index): PolicyRuleData {
            $rule->number = $index + 1;

            return $rule;
        }, $rules, array_keys($rules));

        $groups = $this->groups($policy, $resolver);
        $tagOwners = $this->tagOwners($policy, $resolver);
        $hosts = $this->hosts($policy, $resolver);
        $ssh = $this->ssh($policy, $resolver);

        return new PolicyAnalysisData(
            rules: $rules,
            groups: $groups,
            tagOwners: $tagOwners,
            hosts: $hosts,
            ssh: $ssh,
            matrix: $this->matrix($policy, $rules, $nodes),
            warnings: $this->warnings($rules, $groups, $tagOwners, $hosts, $ssh, $resolver),
            otherSections: array_values(array_diff(array_map(strval(...), array_keys($policy)), self::COVERED_SECTIONS)),
        );
    }

    /**
     * @param  array<array-key, mixed>  $policy
     * @return list<PolicyRuleData>
     */
    private function aclRules(array $policy, PolicySelectorResolver $resolver): array
    {
        return array_map(function (array $acl) use ($resolver): PolicyRuleData {
            $protocol = is_string($acl['proto'] ?? null) && $acl['proto'] !== '' ? $acl['proto'].':' : '';

            return new PolicyRuleData(
                number: 0,
                kind: PolicyRuleKind::Acl,
                sources: $this->selectors($acl['src'] ?? [], $resolver),
                destinations: array_map(function (string $destination) use ($protocol, $resolver): PolicyDestinationData {
                    [$alias, $ports] = self::splitDestination($destination);

                    return new PolicyDestinationData(
                        $resolver->resolve($alias),
                        array_map(fn (string $port): string => $protocol.$port, $ports),
                    );
                }, self::strings($acl['dst'] ?? [])),
            );
        }, self::records($policy['acls'] ?? []));
    }

    /**
     * @param  array<array-key, mixed>  $policy
     * @return list<PolicyRuleData>
     */
    private function grantRules(array $policy, PolicySelectorResolver $resolver): array
    {
        return array_map(function (array $grant) use ($resolver): PolicyRuleData {
            $ports = self::strings($grant['ip'] ?? []);

            return new PolicyRuleData(
                number: 0,
                kind: PolicyRuleKind::Grant,
                sources: $this->selectors($grant['src'] ?? [], $resolver),
                destinations: array_map(
                    fn (PolicySelectorData $selector): PolicyDestinationData => new PolicyDestinationData($selector, $ports),
                    $this->selectors($grant['dst'] ?? [], $resolver),
                ),
                via: self::strings($grant['via'] ?? []),
                capabilities: is_array($grant['app'] ?? null) ? array_map(strval(...), array_keys($grant['app'])) : [],
            );
        }, self::records($policy['grants'] ?? []));
    }

    /**
     * @param  array<array-key, mixed>  $policy
     * @return list<PolicyGroupData>
     */
    private function groups(array $policy, PolicySelectorResolver $resolver): array
    {
        $groups = is_array($policy['groups'] ?? null) ? $policy['groups'] : [];

        return array_map(
            fn (string $name): PolicyGroupData => new PolicyGroupData($name, $this->selectors($groups[$name], $resolver)),
            array_map(strval(...), array_keys($groups)),
        );
    }

    /**
     * @param  array<array-key, mixed>  $policy
     * @return list<PolicyTagOwnerData>
     */
    private function tagOwners(array $policy, PolicySelectorResolver $resolver): array
    {
        $tagOwners = is_array($policy['tagOwners'] ?? null) ? $policy['tagOwners'] : [];

        return array_map(
            fn (string $tag): PolicyTagOwnerData => new PolicyTagOwnerData(
                $resolver->resolve($tag),
                $this->selectors($tagOwners[$tag], $resolver),
            ),
            array_map(strval(...), array_keys($tagOwners)),
        );
    }

    /**
     * @param  array<array-key, mixed>  $policy
     * @return list<PolicyHostData>
     */
    private function hosts(array $policy, PolicySelectorResolver $resolver): array
    {
        $hosts = is_array($policy['hosts'] ?? null) ? $policy['hosts'] : [];

        return array_map(
            fn (string $name): PolicyHostData => new PolicyHostData($resolver->resolve($name), (string) $hosts[$name]),
            array_map(strval(...), array_keys($hosts)),
        );
    }

    /**
     * @param  array<array-key, mixed>  $policy
     * @return list<PolicySshRuleData>
     */
    private function ssh(array $policy, PolicySelectorResolver $resolver): array
    {
        return array_map(fn (array $rule): PolicySshRuleData => new PolicySshRuleData(
            action: is_string($rule['action'] ?? null) ? $rule['action'] : '',
            sources: $this->selectors($rule['src'] ?? [], $resolver),
            destinations: $this->selectors($rule['dst'] ?? [], $resolver),
            users: self::strings($rule['users'] ?? []),
        ), self::records($policy['ssh'] ?? []));
    }

    /**
     * Combine every rule into source and destination pairs. Rules only ever add
     * access, so a pair's ports are the union of the rules that mention it.
     *
     * Rules with a via list are left out, because they steer subnet traffic
     * through named routers and don't describe device-to-device access.
     *
     * @param  array<array-key, mixed>  $policy
     * @param  list<PolicyRuleData>  $rules
     * @param  list<NodeData>  $nodes
     */
    private function matrix(array $policy, array $rules, array $nodes): AccessMatrixData
    {
        $matrixNodes = array_map(fn (NodeData $node): AccessMatrixNodeData => new AccessMatrixNodeData(
            $node->id,
            $node->givenName !== '' ? $node->givenName : $node->name,
            $node->tags === [] ? $node->user?->name : null,
            $node->tags,
        ), $nodes);

        if (($policy['acls'] ?? null) === null && ($policy['grants'] ?? null) === null) {
            return new AccessMatrixData($matrixNodes, $this->openCells($nodes), allowsEverything: true);
        }

        /** @var array<string, array{sourceId: string, destinationId: string, ports: array<string, true>, rules: array<int, true>}> $pairs */
        $pairs = [];

        foreach ($rules as $rule) {
            if ($rule->via !== []) {
                continue;
            }

            $sourceIds = array_values(array_unique(array_merge(...array_map(
                fn (PolicySelectorData $selector): array => $selector->nodeIds,
                $rule->sources,
            ))));

            foreach ($rule->destinations as $destination) {
                foreach ($sourceIds as $sourceId) {
                    foreach ($this->destinationIds($destination, $sourceId, $nodes) as $destinationId) {
                        if ($sourceId === $destinationId) {
                            continue;
                        }

                        $key = "{$sourceId}:{$destinationId}";
                        $pairs[$key] ??= ['sourceId' => $sourceId, 'destinationId' => $destinationId, 'ports' => [], 'rules' => []];
                        $pairs[$key]['rules'][$rule->number] = true;

                        foreach ($destination->ports as $port) {
                            $pairs[$key]['ports'][$port] = true;
                        }
                    }
                }
            }
        }

        $cells = array_map(function (array $pair): AccessMatrixCellData {
            $ports = array_map(strval(...), array_keys($pair['ports']));

            return new AccessMatrixCellData(
                $pair['sourceId'],
                $pair['destinationId'],
                in_array('*', $ports, true) ? ['*'] : $ports,
                array_keys($pair['rules']),
            );
        }, array_values(array_filter($pairs, fn (array $pair): bool => $pair['ports'] !== [])));

        return new AccessMatrixData($matrixNodes, $cells);
    }

    /**
     * List the devices a destination reaches for one source. autogroup:self is
     * the only selector that depends on the source: it means that source's
     * owner's other untagged devices, and tagged sources have no owner.
     *
     * @param  list<NodeData>  $nodes
     * @return list<string>
     */
    private function destinationIds(PolicyDestinationData $destination, string $sourceId, array $nodes): array
    {
        if ($destination->selector->value !== self::SELF) {
            return $destination->selector->nodeIds;
        }

        $source = array_find($nodes, fn (NodeData $node): bool => $node->id === $sourceId);

        if ($source === null || $source->tags !== []) {
            return [];
        }

        return array_values(array_map(
            fn (NodeData $node): string => $node->id,
            array_filter($nodes, fn (NodeData $node): bool => $node->tags === [] && $node->user?->id === $source->user?->id),
        ));
    }

    /**
     * Headscale allows all traffic when a policy has neither section.
     *
     * @param  list<NodeData>  $nodes
     * @return list<AccessMatrixCellData>
     */
    private function openCells(array $nodes): array
    {
        $cells = [];

        foreach ($nodes as $source) {
            foreach ($nodes as $destination) {
                if ($source->id !== $destination->id) {
                    $cells[] = new AccessMatrixCellData($source->id, $destination->id, ['*']);
                }
            }
        }

        return $cells;
    }

    /**
     * Flag names headscale's own check lets through. A wrong user name and a
     * host whose address no longer belongs to anything are both accepted, and
     * both quietly remove access.
     *
     * @param  list<PolicyRuleData>  $rules
     * @param  list<PolicyGroupData>  $groups
     * @param  list<PolicyTagOwnerData>  $tagOwners
     * @param  list<PolicyHostData>  $hosts
     * @param  list<PolicySshRuleData>  $ssh
     * @return list<string>
     */
    private function warnings(array $rules, array $groups, array $tagOwners, array $hosts, array $ssh, PolicySelectorResolver $resolver): array
    {
        $selectors = [
            ...collect($groups)->flatMap(fn (PolicyGroupData $group): array => $group->members),
            ...collect($tagOwners)->flatMap(fn (PolicyTagOwnerData $owner): array => $owner->owners),
            ...collect($rules)->flatMap(fn (PolicyRuleData $rule): array => [
                ...$rule->sources,
                ...array_map(fn (PolicyDestinationData $destination): PolicySelectorData => $destination->selector, $rule->destinations),
            ]),
            ...collect($ssh)->flatMap(fn (PolicySshRuleData $rule): array => [...$rule->sources, ...$rule->destinations]),
        ];

        $unknownUsers = collect($selectors)
            ->filter(fn (PolicySelectorData $selector): bool => $selector->kind === PolicySelectorKind::User)
            ->map(fn (PolicySelectorData $selector): string => $selector->value)
            ->unique()
            ->reject(fn (string $user): bool => $resolver->userExists($user))
            ->map(fn (string $user): string => "{$user} doesn't match any headscale user, so it gives no access.");

        $staleHosts = collect($hosts)
            ->filter(fn (PolicyHostData $host): bool => $resolver->coversNothing($host->host))
            ->map(fn (PolicyHostData $host): string => "Host {$host->host->value} ({$host->address}) doesn't match any device or approved route.");

        return array_values($unknownUsers->merge($staleHosts)->all());
    }

    /**
     * @return list<PolicySelectorData>
     */
    private function selectors(mixed $values, PolicySelectorResolver $resolver): array
    {
        return array_map($resolver->resolve(...), self::strings($values));
    }

    /**
     * Split a destination like "tag:web:80,443" at its last colon.
     *
     * @return array{string, list<string>}
     */
    private static function splitDestination(string $destination): array
    {
        $separator = strrpos($destination, ':');

        if ($separator === false) {
            return [$destination, []];
        }

        return [
            str_replace(['[', ']'], '', substr($destination, 0, $separator)),
            explode(',', substr($destination, $separator + 1)),
        ];
    }

    /**
     * @return list<array<array-key, mixed>>
     */
    private static function records(mixed $values): array
    {
        return is_array($values) ? array_values(array_filter($values, is_array(...))) : [];
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $values): array
    {
        return is_array($values) ? array_values(array_filter($values, is_string(...))) : [];
    }
}
