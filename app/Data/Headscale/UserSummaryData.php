<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class UserSummaryData extends Data
{
    public function __construct(
        public UserData $user,
        public int $deviceCount = 0,
        public int $preAuthKeyCount = 0,
    ) {}
}
