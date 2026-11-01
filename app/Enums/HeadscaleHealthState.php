<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum HeadscaleHealthState: string
{
    case Healthy = 'healthy';
    case Degraded = 'degraded';
    case Unreachable = 'unreachable';
}
