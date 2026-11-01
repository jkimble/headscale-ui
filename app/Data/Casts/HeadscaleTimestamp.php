<?php

namespace App\Data\Casts;

use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

class HeadscaleTimestamp implements Cast
{
    private const string GO_ZERO_TIME_PREFIX = '0001-01-01';

    /**
     * Treat Go's zero time as "not set" so it is never shown as a real date.
     *
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<Data>  $context
     */
    public function cast(DataProperty $property, mixed $value, array $properties, CreationContext $context): ?string
    {
        if (! is_string($value) || str_starts_with($value, self::GO_ZERO_TIME_PREFIX)) {
            return null;
        }

        return $value;
    }
}
