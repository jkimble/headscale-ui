<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum BulkNodeAction: string
{
    case AddTag = 'add-tag';
    case RemoveTag = 'remove-tag';
    case Expire = 'expire';
    case Delete = 'delete';

    public function label(): string
    {
        return match ($this) {
            self::AddTag => 'Add tag',
            self::RemoveTag => 'Remove tag',
            self::Expire => 'Log out',
            self::Delete => 'Delete',
        };
    }
}
