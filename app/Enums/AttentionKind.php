<?php

namespace App\Enums;

enum AttentionKind: string
{
    case PendingRoute = 'pending-route';
    case ExpiringNode = 'expiring-node';
    case ExpiringPreAuthKey = 'expiring-pre-auth-key';
    case ExpiringApiKey = 'expiring-api-key';
    case StaleNode = 'stale-node';

    public function isExpiry(): bool
    {
        return in_array($this, [self::ExpiringNode, self::ExpiringPreAuthKey, self::ExpiringApiKey], true);
    }
}
