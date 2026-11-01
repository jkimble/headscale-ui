<?php

namespace App\Concerns;

trait UsernameRules
{
    /**
     * Mirror the rules headscale applies to a user name.
     *
     * @return list<string>
     */
    private function usernameRules(): array
    {
        return ['required', 'string', 'min:2', 'max:255', 'regex:/^\p{L}[\p{L}\p{N}._@-]*$/u', 'not_regex:/@.*@/'];
    }

    /**
     * @return array<string, string>
     */
    private function usernameMessages(): array
    {
        return [
            'name.regex' => 'Start with a letter and use only letters, numbers, dots, hyphens, underscores and @.',
            'name.not_regex' => 'A user name can contain only one @.',
        ];
    }
}
