<?php

namespace App\Data\Headscale;

use App\Data\Casts\HeadscaleTimestamp;
use App\Enums\RegisterMethod;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;

class NodeData extends Data
{
    /**
     * @param  list<string>  $ipAddresses
     * @param  list<string>  $approvedRoutes
     * @param  list<string>  $availableRoutes
     * @param  list<string>  $subnetRoutes
     * @param  list<string>  $tags
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $givenName = '',
        public string $machineKey = '',
        public string $nodeKey = '',
        public string $discoKey = '',
        public array $ipAddresses = [],
        public ?UserData $user = null,
        #[WithCast(HeadscaleTimestamp::class)]
        public ?string $lastSeen = null,
        #[WithCast(HeadscaleTimestamp::class)]
        public ?string $expiry = null,
        #[WithCast(HeadscaleTimestamp::class)]
        public ?string $createdAt = null,
        public ?PreAuthKeyData $preAuthKey = null,
        public RegisterMethod $registerMethod = RegisterMethod::Unspecified,
        public bool $online = false,
        public array $approvedRoutes = [],
        public array $availableRoutes = [],
        public array $subnetRoutes = [],
        public array $tags = [],
    ) {}
}
