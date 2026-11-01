<?php

namespace App\Data\Headscale;

use App\Data\Casts\HeadscaleTimestamp;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;

class ApiKeyData extends Data
{
    public function __construct(
        public string $id,
        public string $prefix,
        #[WithCast(HeadscaleTimestamp::class)]
        public ?string $expiration = null,
        #[WithCast(HeadscaleTimestamp::class)]
        public ?string $createdAt = null,
        #[WithCast(HeadscaleTimestamp::class)]
        public ?string $lastSeen = null,
    ) {}
}
