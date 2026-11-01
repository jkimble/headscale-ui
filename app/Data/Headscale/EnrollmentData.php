<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class EnrollmentData extends Data
{
    public function __construct(
        public string $key,
        public string $loginServer,
        public string $command,
        public string $qrCodeSvg,
    ) {}
}
