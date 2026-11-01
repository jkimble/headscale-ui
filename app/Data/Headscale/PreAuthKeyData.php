<?php

namespace App\Data\Headscale;

use App\Data\Casts\HeadscaleTimestamp;
use App\Enums\NodeExpiryStatus;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;

class PreAuthKeyData extends Data
{
    #[Computed]
    public NodeExpiryStatus $expiryStatus;

    /**
     * Headscale returns the full secret only when a key is created. Keys in a
     * list are masked, except legacy keys, which it stored in plain text.
     */
    #[Computed]
    public bool $isMasked;

    #[Computed]
    public bool $isUsable;

    /**
     * @param  list<string>  $aclTags
     */
    public function __construct(
        public string $id,
        public string $key = '',
        public ?UserData $user = null,
        public bool $reusable = false,
        public bool $ephemeral = false,
        public bool $used = false,
        #[WithCast(HeadscaleTimestamp::class)]
        public ?string $expiration = null,
        #[WithCast(HeadscaleTimestamp::class)]
        public ?string $createdAt = null,
        public array $aclTags = [],
    ) {
        $this->expiryStatus = NodeExpiryStatus::fromExpiry($expiration);
        $this->isMasked = str_ends_with($key, '***');
        $this->isUsable = $this->expiryStatus !== NodeExpiryStatus::Expired && ($reusable || ! $used);
    }
}
