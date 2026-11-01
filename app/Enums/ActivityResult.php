<?php

namespace App\Enums;

enum ActivityResult: string
{
    case Succeeded = 'succeeded';
    case Partial = 'partial';
    case Failed = 'failed';
}
