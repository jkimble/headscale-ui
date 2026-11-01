<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class PolicySshRuleData extends Data
{
    /**
     * @param  list<PolicySelectorData>  $sources
     * @param  list<PolicySelectorData>  $destinations
     * @param  list<string>  $users
     */
    public function __construct(
        public string $action,
        public array $sources = [],
        public array $destinations = [],
        public array $users = [],
    ) {}
}
