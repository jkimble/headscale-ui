<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class PolicyDestinationData extends Data
{
    /**
     * @param  list<string>  $ports
     */
    public function __construct(
        public PolicySelectorData $selector,
        public array $ports = [],
    ) {}
}
