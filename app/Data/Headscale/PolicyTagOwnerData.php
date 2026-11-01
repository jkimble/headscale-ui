<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class PolicyTagOwnerData extends Data
{
    /**
     * @param  list<PolicySelectorData>  $owners
     */
    public function __construct(
        public PolicySelectorData $tag,
        public array $owners = [],
    ) {}
}
