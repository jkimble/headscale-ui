<?php

namespace App\Data\Headscale;

use App\Data\Casts\HeadscaleTimestamp;
use App\Enums\NodeExpiryStatus;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;

class ApiKeyData extends Data
{
    #[Computed]
    public NodeExpiryStatus $expiryStatus;

    public function __construct(
        public string $id,
        public string $prefix,
        #[WithCast(HeadscaleTimestamp::class)]
        public ?string $expiration = null,
        #[WithCast(HeadscaleTimestamp::class)]
        public ?string $createdAt = null,
        #[WithCast(HeadscaleTimestamp::class)]
        public ?string $lastSeen = null,
    ) {
        $this->expiryStatus = NodeExpiryStatus::fromExpiry($expiration);
    }
}
