<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum RegisterMethod: string
{
    case Unspecified = 'REGISTER_METHOD_UNSPECIFIED';
    case AuthKey = 'REGISTER_METHOD_AUTH_KEY';
    case Cli = 'REGISTER_METHOD_CLI';
    case Oidc = 'REGISTER_METHOD_OIDC';
}
