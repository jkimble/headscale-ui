<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class CreatedApiKeyData extends Data
{
    public function __construct(
        public string $apiKey,
    ) {}
}
