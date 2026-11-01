<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum NodeExpiryAction: string
{
    case LogOutNow = 'log-out-now';
    case SetDate = 'set-date';
    case Disable = 'disable';
}
