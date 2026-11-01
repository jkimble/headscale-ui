<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum BulkOperationStatus: string
{
    case Queued = 'queued';
    case Finished = 'finished';
    case Failed = 'failed';
}
