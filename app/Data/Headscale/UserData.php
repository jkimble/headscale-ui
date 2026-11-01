<?php

namespace App\Data\Headscale;

use App\Data\Casts\HeadscaleTimestamp;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;

class UserData extends Data
{
    public function __construct(
        public string $id,
        public string $name,
        public string $displayName = '',
        public string $email = '',
        public string $provider = '',
        public string $providerId = '',
        public string $profilePicUrl = '',
        #[WithCast(HeadscaleTimestamp::class)]
        public ?string $createdAt = null,
    ) {}
}
