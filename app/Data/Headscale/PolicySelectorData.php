<?php

namespace App\Data\Headscale;

use App\Enums\PolicySelectorKind;
use Spatie\LaravelData\Data;

class PolicySelectorData extends Data
{
    /**
     * @param  list<string>  $nodeIds
     * @param  list<string>  $routedByNodeIds
     */
    public function __construct(
        public string $value,
        public PolicySelectorKind $kind,
        public ?string $description = null,
        public array $nodeIds = [],
        public array $routedByNodeIds = [],
    ) {}
}
