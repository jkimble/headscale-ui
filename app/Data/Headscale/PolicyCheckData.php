<?php

namespace App\Data\Headscale;

use Spatie\LaravelData\Data;

class PolicyCheckData extends Data
{
    /**
     * @param  list<string>  $warnings
     */
    public function __construct(
        public bool $valid,
        public ?string $message = null,
        public ?int $line = null,
        public ?int $column = null,
        public array $warnings = [],
    ) {}

    /**
     * Build the result for a refused policy, picking out the position when
     * headscale's message gives one.
     */
    public static function rejected(string $message): self
    {
        $hasPosition = preg_match('/line (\d+), column (\d+)/', $message, $position) === 1;

        return new self(
            false,
            $message,
            $hasPosition ? (int) $position[1] : null,
            $hasPosition ? (int) $position[2] : null,
        );
    }
}
