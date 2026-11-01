<?php

namespace App\Services\Headscale;

use App\Enums\RegisterMethod;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Realistic demo data in the same shape the headscale API returns.
 *
 * The fixture covers every state the UI has to show: online and offline nodes,
 * exit nodes, subnet routers, routes awaiting approval, expired and expiring
 * nodes and keys, tagged nodes, and an OIDC user.
 *
 * @phpstan-type Record array<string, mixed>
 * @phpstan-type State array{
 *     users: array<array-key, Record>,
 *     nodes: array<array-key, Record>,
 *     preAuthKeys: array<array-key, Record>,
 *     apiKeys: array<array-key, Record>,
 *     policy: array{policy: string, updatedAt: string|null}|null,
 *     nextId: int,
 * }
 */
class FakeHeadscaleFixtures
{
    private const string POLICY = <<<'HUJSON'
    {
        // Demo policy for the fake driver.
        "groups": {
            "group:admins": ["alice@"],
            "group:family": ["alice@", "bob@", "carol@"],
        },
        "tagOwners": {
            "tag:server": ["group:admins"],
            "tag:media": ["group:admins"],
            "tag:router": ["group:admins"],
        },
        "hosts": {
            "homelab": "10.77.0.0/24",
        },
        "acls": [
            {"action": "accept", "src": ["group:admins"], "dst": ["*:*"]},
            {"action": "accept", "src": ["group:family"], "dst": ["tag:media:*", "homelab:443"]},
        ],
        "ssh": [
            {"action": "accept", "src": ["group:admins"], "dst": ["tag:server"], "users": ["root"]},
        ],
    }
    HUJSON;

    /**
     * Build the initial state of the fake server.
     *
     * @return State
     */
    public static function state(bool $hasPolicy = true): array
    {
        $now = CarbonImmutable::now('UTC');

        return [
            'users' => [
                '1' => self::user('1', 'alice', 'Alice Nguyen', 'alice@example.com', $now->subMonths(14)),
                '2' => self::user('2', 'bob', 'Bob Martin', 'bob@example.com', $now->subMonths(9), provider: 'oidc'),
                '3' => self::user('3', 'carol', 'Carol Diaz', 'carol@example.com', $now->subMonths(6)),
                '4' => self::user('4', 'guest', '', '', $now->subDays(20)),
            ],
            'nodes' => [
                '1' => self::node('1', 'homelab-gateway', '1', $now, [
                    'lastSeen' => $now,
                    'createdAt' => $now->subMonths(13),
                    'tags' => ['tag:router'],
                    'availableRoutes' => ['0.0.0.0/0', '::/0', '10.77.0.0/24'],
                    'approvedRoutes' => ['0.0.0.0/0', '::/0', '10.77.0.0/24'],
                ]),
                '2' => self::node('2', 'nas', '1', $now, [
                    'lastSeen' => $now->subSeconds(40),
                    'createdAt' => $now->subMonths(12),
                    'tags' => ['tag:server', 'tag:media'],
                ]),
                '3' => self::node('3', 'office-router', '1', $now, [
                    'lastSeen' => $now->subMinute(),
                    'createdAt' => $now->subMonths(3),
                    'tags' => ['tag:router'],
                    'availableRoutes' => ['10.20.0.0/24', '10.20.1.0/24'],
                    'approvedRoutes' => ['10.20.0.0/24'],
                ]),
                '4' => self::node('4', 'alice-macbook', '1', $now, [
                    'lastSeen' => $now,
                    'createdAt' => $now->subMonths(10),
                    'expiry' => $now->addDays(120),
                ]),
                '5' => self::node('5', 'alice-iphone', '1', $now, [
                    'online' => false,
                    'lastSeen' => $now->subHours(6),
                    'createdAt' => $now->subMonths(10),
                    'expiry' => $now->addDays(4),
                ]),
                '6' => self::node('6', 'bob-laptop', '2', $now, [
                    'lastSeen' => $now->subMinutes(2),
                    'createdAt' => $now->subMonths(8),
                    'expiry' => $now->addDays(60),
                    'registerMethod' => RegisterMethod::Oidc,
                ]),
                '7' => self::node('7', 'bob-travel-vps', '2', $now, [
                    'online' => false,
                    'lastSeen' => $now->subDays(2),
                    'createdAt' => $now->subMonths(5),
                    'availableRoutes' => ['0.0.0.0/0', '::/0'],
                    'registerMethod' => RegisterMethod::Oidc,
                ]),
                '8' => self::node('8', 'carol-desktop', '3', $now, [
                    'online' => false,
                    'lastSeen' => $now->subDays(45),
                    'createdAt' => $now->subMonths(6),
                    'expiry' => $now->subDays(10),
                ]),
                '9' => self::node('9', 'carol-pixel', '3', $now, [
                    'lastSeen' => $now,
                    'createdAt' => $now->subMonths(2),
                    'registerMethod' => RegisterMethod::Cli,
                    'ipAddresses' => ['100.64.0.9'],
                ]),
            ],
            'preAuthKeys' => [
                '1' => self::preAuthKey('1', '1', $now->subMonths(13), $now->addMonths(2), [
                    'reusable' => true,
                    'aclTags' => ['tag:server'],
                ]),
                '2' => self::preAuthKey('2', '3', $now->subDays(25), $now->addDays(5)),
                '3' => self::preAuthKey('3', '2', $now->subDays(60), $now->subDays(30), ['used' => true]),
            ],
            'apiKeys' => [
                '1' => self::apiKey('1', 'hskey-api-kp4qmXv2a1bc-***', $now->subMonths(6), $now->addMonths(6), $now->subMinutes(3)),
                '2' => self::apiKey('2', 'hskey-api-r7TfLz9cd2ef-***', $now->subMonths(4), $now->addDays(6), $now->subDays(12)),
            ],
            'policy' => $hasPolicy ? [
                'policy' => self::POLICY,
                'updatedAt' => self::timestamp($now->subDays(9)),
            ] : null,
            'nextId' => 100,
        ];
    }

    /**
     * Build a user record.
     *
     * @return Record
     */
    public static function user(
        string $id,
        string $name,
        string $displayName,
        string $email,
        CarbonImmutable $createdAt,
        string $pictureUrl = '',
        string $provider = '',
    ): array {
        return [
            'id' => $id,
            'name' => $name,
            'displayName' => $displayName,
            'email' => $email,
            'createdAt' => self::timestamp($createdAt),
            'provider' => $provider,
            'providerId' => $provider === '' ? '' : "https://idp.example.com/{$name}",
            'profilePicUrl' => $pictureUrl,
        ];
    }

    /**
     * Build a node record. The owner is stored by ID and joined when read.
     *
     * @param  array<string, mixed>  $overrides
     * @return Record
     */
    public static function node(string $id, string $name, string $userId, CarbonImmutable $now, array $overrides = []): array
    {
        $approvedRoutes = $overrides['approvedRoutes'] ?? [];
        $availableRoutes = $overrides['availableRoutes'] ?? [];
        $registerMethod = $overrides['registerMethod'] ?? RegisterMethod::AuthKey;

        return [
            'id' => $id,
            'machineKey' => 'mkey:'.hash('sha256', "machine-{$name}"),
            'nodeKey' => 'nodekey:'.hash('sha256', "node-{$name}"),
            'discoKey' => 'discokey:'.hash('sha256', "disco-{$name}"),
            'ipAddresses' => $overrides['ipAddresses'] ?? ["100.64.0.{$id}", "fd7a:115c:a1e0::{$id}"],
            'name' => $name,
            'givenName' => $name,
            'userId' => $userId,
            'lastSeen' => self::timestamp($overrides['lastSeen'] ?? $now),
            'expiry' => self::timestamp($overrides['expiry'] ?? null),
            'createdAt' => self::timestamp($overrides['createdAt'] ?? $now),
            'preAuthKeyId' => $registerMethod === RegisterMethod::AuthKey ? '1' : null,
            'registerMethod' => $registerMethod->value,
            'online' => $overrides['online'] ?? true,
            'approvedRoutes' => $approvedRoutes,
            'availableRoutes' => $availableRoutes,
            'subnetRoutes' => array_values(array_intersect($approvedRoutes, $availableRoutes)),
            'tags' => $overrides['tags'] ?? [],
        ];
    }

    /**
     * Build a pre-auth key record. The key is masked because headscale only
     * returns the full secret once, when the key is created.
     *
     * @param  array<string, mixed>  $overrides
     * @return Record
     */
    public static function preAuthKey(
        string $id,
        ?string $userId,
        CarbonImmutable $createdAt,
        ?CarbonImmutable $expiration,
        array $overrides = [],
    ): array {
        return [
            'id' => $id,
            'key' => 'hskey-auth-'.substr(hash('sha256', "pre-auth-{$id}"), 0, 12).'-***',
            'userId' => $userId,
            'reusable' => $overrides['reusable'] ?? false,
            'ephemeral' => $overrides['ephemeral'] ?? false,
            'used' => $overrides['used'] ?? false,
            'expiration' => self::timestamp($expiration),
            'createdAt' => self::timestamp($createdAt),
            'aclTags' => $overrides['aclTags'] ?? [],
        ];
    }

    /**
     * Build an API key record.
     *
     * @return Record
     */
    public static function apiKey(
        string $id,
        string $prefix,
        CarbonImmutable $createdAt,
        ?CarbonImmutable $expiration,
        ?CarbonImmutable $lastSeen = null,
    ): array {
        return [
            'id' => $id,
            'prefix' => $prefix,
            'expiration' => self::timestamp($expiration),
            'createdAt' => self::timestamp($createdAt),
            'lastSeen' => self::timestamp($lastSeen),
        ];
    }

    /**
     * Generate a secret in the format headscale uses.
     */
    public static function secret(string $kind): string
    {
        return "hskey-{$kind}-".Str::random(12).'-'.Str::random(64);
    }

    public static function timestamp(?CarbonImmutable $moment): ?string
    {
        return $moment?->setTimezone('UTC')->format('Y-m-d\TH:i:s.u\Z');
    }
}
