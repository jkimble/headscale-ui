<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class BulkItemResultData extends Data
{
    public function __construct(
        public string $nodeId,
        public string $nodeName,
        public bool $succeeded,
        public ?string $message = null,
    ) {}
}
