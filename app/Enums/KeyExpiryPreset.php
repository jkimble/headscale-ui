<?php

namespace App\Enums;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum KeyExpiryPreset: string
{
    case OneHour = '1h';
    case OneDay = '1d';
    case SevenDays = '7d';
    case ThirtyDays = '30d';
    case NinetyDays = '90d';
    case Custom = 'custom';
    case Never = 'never';

    private const int NEVER_YEARS = 100;

    /**
     * Work out the expiry date to send to headscale.
     *
     * "Never" is a date a century away because leaving the date out does not
     * work: headscale stores that as Go's zero time, so the key is already
     * expired when it is created.
     */
    public function expiresAt(?CarbonInterface $customExpiry = null): CarbonImmutable
    {
        $now = CarbonImmutable::now();

        return match ($this) {
            self::OneHour => $now->addHour(),
            self::OneDay => $now->addDay(),
            self::SevenDays => $now->addDays(7),
            self::ThirtyDays => $now->addDays(30),
            self::NinetyDays => $now->addDays(90),
            self::Never => $now->addYears(self::NEVER_YEARS),
            self::Custom => CarbonImmutable::instance($customExpiry ?? $now),
        };
    }
}
