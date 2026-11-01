<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class TagCatalogData extends Data
{
    /**
     * @param  list<string>  $tags
     */
    public function __construct(
        public bool $policyReadable,
        public array $tags = [],
    ) {}
}
