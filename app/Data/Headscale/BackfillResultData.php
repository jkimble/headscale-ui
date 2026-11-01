<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class BackfillResultData extends Data
{
    /**
     * @param  list<string>  $changes
     */
    public function __construct(
        public array $changes = [],
    ) {}
}
