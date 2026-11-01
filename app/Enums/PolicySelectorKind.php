<?php

namespace App\Enums;

enum PolicySelectorKind: string
{
    case Wildcard = 'wildcard';
    case User = 'user';
    case Group = 'group';
    case Tag = 'tag';
    case AutoGroup = 'autogroup';
    case Host = 'host';
    case Address = 'address';
}
