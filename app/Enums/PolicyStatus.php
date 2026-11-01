<?php

namespace App\Enums;

enum PolicyStatus: string
{
    case Stored = 'stored';
    case NotSet = 'not-set';
    case FileBacked = 'file-backed';
    case FileMissing = 'file-missing';

    /**
     * Headscale only accepts policy writes when it keeps the policy in its database.
     */
    public function isEditable(): bool
    {
        return in_array($this, [self::Stored, self::NotSet], true);
    }
}
