<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class HealthData extends Data
{
    public function __construct(
        public bool $databaseConnectivity = false,
    ) {}
}
