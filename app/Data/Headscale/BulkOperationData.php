<?php

namespace App\Data\Headscale;

use App\Enums\BulkOperationStatus;
use Spatie\LaravelData\Data;

class BulkOperationData extends Data
{
    /**
     * @param  list<BulkItemResultData>  $results
     */
    public function __construct(
        public string $id,
        public string $label,
        public int $total,
        public BulkOperationStatus $status = BulkOperationStatus::Queued,
        public array $results = [],
        public ?string $failureMessage = null,
    ) {}
}
