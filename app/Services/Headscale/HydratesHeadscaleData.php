<?php

namespace App\Services\Headscale;

use Spatie\LaravelData\Data;

trait HydratesHeadscaleData
{
    /**
     * Hydrate API records into a list of Data objects.
     *
     * @template TData of Data
     *
     * @param  class-string<TData>  $dataClass
     * @param  array<array-key, mixed>  $records
     * @return list<TData>
     */
    private function hydrateList(string $dataClass, array $records): array
    {
        return array_values(array_map($dataClass::from(...), $records));
    }
}
