<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class PolicyAnalysisData extends Data
{
    /**
     * @param  list<PolicyRuleData>  $rules
     * @param  list<PolicyGroupData>  $groups
     * @param  list<PolicyTagOwnerData>  $tagOwners
     * @param  list<PolicyHostData>  $hosts
     * @param  list<PolicySshRuleData>  $ssh
     * @param  list<string>  $warnings
     * @param  list<string>  $otherSections
     */
    public function __construct(
        public array $rules,
        public array $groups,
        public array $tagOwners,
        public array $hosts,
        public array $ssh,
        public AccessMatrixData $matrix,
        public array $warnings = [],
        public array $otherSections = [],
    ) {}
}
