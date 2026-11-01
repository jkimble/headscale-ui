<?php

namespace App\Data\Headscale;

use App\Data\Casts\HeadscaleTimestamp;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;

class PolicyData extends Data
{
    public function __construct(
        public string $policy = '',
        #[WithCast(HeadscaleTimestamp::class)]
        public ?string $updatedAt = null,
    ) {}
}
