<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class RouteEntryData extends Data
{
    public function __construct(
        public string $nodeId,
        public string $nodeName,
        public ?string $ownerName,
        public bool $online,
        public string $route,
        public bool $isAdvertised = true,
    ) {}
}
