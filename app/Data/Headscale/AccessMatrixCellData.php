<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class AccessMatrixCellData extends Data
{
    /**
     * @param  list<string>  $ports
     * @param  list<int>  $ruleNumbers
     */
    public function __construct(
        public string $sourceId,
        public string $destinationId,
        public array $ports = [],
        public array $ruleNumbers = [],
    ) {}
}
