<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class AddressCoverageData extends Data
{
    public function __construct(
        public int $devices,
        public int $withIpv4,
        public int $withIpv6,
    ) {}
}
