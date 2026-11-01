<?php

namespace App\Services\Headscale;

use App\Data\Headscale\NodeData;
use App\Data\Headscale\PreAuthKeyData;
use App\Data\Headscale\UserData;
use App\Data\Headscale\UserSummaryData;
use App\Enums\GrpcStatus;
use App\Exceptions\HeadscaleException;

class UserDirectory
{
    public function __construct(private readonly HeadscaleClient $headscale) {}

    /**
     * List every user with how many devices and pre-auth keys they own.
     *
     * @return list<UserSummaryData>
     */
    public function summaries(): array
    {
        $nodes = collect($this->headscale->listNodes())->countBy(fn (NodeData $node): string => $node->user->id ?? '');
        $keys = collect($this->headscale->listPreAuthKeys())->countBy(fn (PreAuthKeyData $key): string => $key->user->id ?? '');

        return array_map(fn (UserData $user): UserSummaryData => new UserSummaryData(
            user: $user,
            deviceCount: $nodes->get($user->id, 0),
            preAuthKeyCount: $keys->get($user->id, 0),
        ), $this->headscale->listUsers());
    }

    /**
     * Find one user. Headscale answers an unknown ID with an empty list, so this
     * turns that into the same not found error other lookups give.
     */
    public function find(string $userId): UserData
    {
        return $this->headscale->listUsers(id: $userId)[0]
            ?? throw new HeadscaleException('user not found', GrpcStatus::NotFound);
    }

    /**
     * @return list<NodeData>
     */
    public function devicesOf(string $userId): array
    {
        return array_values(array_filter(
            $this->headscale->listNodes(),
            fn (NodeData $node): bool => $node->user?->id === $userId,
        ));
    }

    /**
     * @return list<PreAuthKeyData>
     */
    public function preAuthKeysOf(string $userId): array
    {
        return array_values(array_filter(
            $this->headscale->listPreAuthKeys(),
            fn (PreAuthKeyData $key): bool => $key->user?->id === $userId,
        ));
    }
}
