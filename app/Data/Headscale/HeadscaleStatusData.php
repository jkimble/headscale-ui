<?php

namespace App\Data\Headscale;

use App\Enums\HeadscaleHealthState;
use Spatie\LaravelData\Data;

class HeadscaleStatusData extends Data
{
    public function __construct(
        public HeadscaleHealthState $state,
        public string $message,
    ) {}
}
