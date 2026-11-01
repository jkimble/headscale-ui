<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class AccessMatrixData extends Data
{
    /**
     * @param  list<AccessMatrixNodeData>  $nodes
     * @param  list<AccessMatrixCellData>  $cells
     */
    public function __construct(
        public array $nodes = [],
        public array $cells = [],
        public bool $allowsEverything = false,
    ) {}
}
