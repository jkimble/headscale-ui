<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class TailnetOverviewData extends Data
{
    /**
     * @param  list<AttentionItemData>  $attention
     */
    public function __construct(
        public TailnetCountsData $counts,
        public array $attention = [],
    ) {}
}
