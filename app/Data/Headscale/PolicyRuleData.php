<?php

namespace App\Data\Headscale;

use App\Enums\PolicyRuleKind;
use Spatie\LaravelData\Data;

class PolicyRuleData extends Data
{
    /**
     * @param  list<PolicySelectorData>  $sources
     * @param  list<PolicyDestinationData>  $destinations
     * @param  list<string>  $via
     * @param  list<string>  $capabilities
     */
    public function __construct(
        public int $number,
        public PolicyRuleKind $kind,
        public array $sources = [],
        public array $destinations = [],
        public array $via = [],
        public array $capabilities = [],
    ) {}
}
