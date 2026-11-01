<?php

namespace App\Data\Headscale;

use App\Data\Casts\HeadscaleTimestamp;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;

class PreAuthKeyData extends Data
{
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
    ) {}
}
