<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class AccessMatrixNodeData extends Data
{
    /**
     * @param  list<string>  $tags
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?string $owner = null,
        public array $tags = [],
    ) {}
}
