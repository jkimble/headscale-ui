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
    case ApproveRoutes = 'approve-routes';

    public function label(): string
    {
        return match ($this) {
            self::AddTag => 'Add tag',
            self::RemoveTag => 'Remove tag',
            self::Expire => 'Log out',
            self::Delete => 'Delete',
            self::ApproveRoutes => 'Approve routes',
        };
    }

    public function activityAction(): ActivityAction
    {
        return match ($this) {
            self::AddTag => ActivityAction::DevicesTagAdded,
            self::RemoveTag => ActivityAction::DevicesTagRemoved,
            self::Expire => ActivityAction::DevicesExpired,
            self::Delete => ActivityAction::DevicesDeleted,
            self::ApproveRoutes => ActivityAction::RoutesApproved,
        };
    }
}
