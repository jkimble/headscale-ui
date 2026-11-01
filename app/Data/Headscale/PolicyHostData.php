<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class PolicyHostData extends Data
{
    public function __construct(
        public PolicySelectorData $host,
        public string $address,
    ) {}
}
