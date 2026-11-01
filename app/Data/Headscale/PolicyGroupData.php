<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class PolicyGroupData extends Data
{
    /**
     * @param  list<PolicySelectorData>  $members
     */
    public function __construct(
        public string $name,
        public array $members = [],
    ) {}
}
