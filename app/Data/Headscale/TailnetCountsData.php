<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class TailnetCountsData extends Data
{
    public function __construct(
        public int $totalNodes,
        public int $onlineNodes,
        public int $offlineNodes,
        public int $exitNodes,
        public int $subnetRouters,
        public int $users,
        public int $activePreAuthKeys,
        public int $activeApiKeys,
        public int $pendingRoutes,
    ) {}
}
