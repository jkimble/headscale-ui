<?php

namespace App\Data\Headscale;

use App\Enums\AttentionKind;
use Spatie\LaravelData\Data;

class AttentionItemData extends Data
{
    public function __construct(
        public AttentionKind $kind,
        public string $title,
        public ?string $detail = null,
        public ?string $targetId = null,
        public ?string $at = null,
    ) {}
}
