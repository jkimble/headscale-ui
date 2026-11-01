<?php

namespace App\Data\Headscale;

use App\Data\Casts\HeadscaleTimestamp;
use App\Enums\NodeExpiryStatus;
use App\Enums\RegisterMethod;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;

class NodeData extends Data
{
    private const array EXIT_ROUTES = ['0.0.0.0/0', '::/0'];

    #[Computed]
    public ?string $ipv4;

    #[Computed]
    public ?string $ipv6;

    #[Computed]
    public bool $isExitNode;

    #[Computed]
    public bool $isSubnetRouter;

    /** @var list<string> */
    #[Computed]
    public array $pendingRoutes;

    #[Computed]
    public NodeExpiryStatus $expiryStatus;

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
    ) {
        $this->ipv4 = collect($ipAddresses)->first(fn (string $address): bool => ! str_contains($address, ':'));
        $this->ipv6 = collect($ipAddresses)->first(fn (string $address): bool => str_contains($address, ':'));
        $this->isExitNode = array_intersect($availableRoutes, self::EXIT_ROUTES) !== [];
        $this->isSubnetRouter = array_diff($availableRoutes, self::EXIT_ROUTES) !== [];
        $this->pendingRoutes = array_values(array_diff($availableRoutes, $approvedRoutes));
        $this->expiryStatus = NodeExpiryStatus::fromExpiry($expiry);
    }
}
