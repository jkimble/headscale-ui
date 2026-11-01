<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Cidr implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::isValid($value)) {
            $fail('The :attribute must be a route in CIDR form, such as 10.0.0.0/24.');
        }
    }

    public static function isValid(string $route): bool
    {
        [$address, $prefix] = array_pad(explode('/', $route, 2), 2, null);

        if ($prefix === null || ! ctype_digit($prefix) || filter_var($address, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        return (int) $prefix <= (str_contains($address, ':') ? 128 : 32);
    }
}
