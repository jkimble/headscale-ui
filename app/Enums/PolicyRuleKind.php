<?php

namespace App\Enums;

enum PolicyRuleKind: string
{
    case Acl = 'acl';
    case Grant = 'grant';
}
