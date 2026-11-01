<?php

namespace App\Data\Headscale;

use App\Enums\PolicyStatus;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Data;

class PolicySnapshotData extends Data
{
    #[Computed]
    public bool $isEditable;

    public function __construct(
        public PolicyStatus $status,
        public string $body = '',
        public ?string $updatedAt = null,
    ) {
        $this->isEditable = $status->isEditable();
    }
}
