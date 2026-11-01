<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class ExitNodeData extends Data
{
    /**
     * @param  list<string>  $routes
     */
    public function __construct(
        public string $nodeId,
        public string $nodeName,
        public ?string $ownerName,
        public bool $online,
        public bool $enabled,
        public array $routes = [],
    ) {}
}
