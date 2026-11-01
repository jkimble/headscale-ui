<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class RouteOverviewData extends Data
{
    /**
     * @param  list<RouteEntryData>  $pending
     * @param  list<RouteEntryData>  $approved
     * @param  list<ExitNodeData>  $exitNodes
     */
    public function __construct(
        public array $pending = [],
        public array $approved = [],
        public array $exitNodes = [],
    ) {}
}
