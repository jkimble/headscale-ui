<?php

namespace App\Enums;

use Carbon\CarbonImmutable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum NodeExpiryStatus: string
{
    case Never = 'never';
    case Active = 'active';
    case ExpiringSoon = 'expiring-soon';
    case Expired = 'expired';

    private const int SOON_DAYS = 7;

    public static function fromExpiry(?string $expiry): self
    {
        if ($expiry === null) {
            return self::Never;
        }

        $moment = CarbonImmutable::parse($expiry);

        return match (true) {
            $moment->isPast() => self::Expired,
            $moment->lessThan(now()->addDays(self::SOON_DAYS)) => self::ExpiringSoon,
            default => self::Active,
        };
    }
}
