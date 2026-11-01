<?php

namespace App\Concerns;

use App\Services\Headscale\DeclaredTags;
use Closure;
use Illuminate\Validation\Validator;

trait ValidatesDeclaredTags
{
    private const string TAG_FORMAT = 'regex:/^tag:[^\s,]+$/';

    private const string TAG_FORMAT_MESSAGE = 'Tags must start with tag: and contain no spaces.';

    /**
     * Reject tags the policy does not declare, before headscale does. When the
     * policy cannot be read, the decision is left to headscale.
     *
     * @param  Closure(): array<int, mixed>  $submittedTags
     * @return callable(Validator): void
     */
    private function rejectUndeclaredTags(string $field, Closure $submittedTags): callable
    {
        return function (Validator $validator) use ($field, $submittedTags): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $catalog = app(DeclaredTags::class)->load();

            if (! $catalog->policyReadable) {
                return;
            }

            $undeclaredTags = array_diff($submittedTags(), $catalog->tags);

            if ($undeclaredTags !== []) {
                $validator->errors()->add($field, implode(', ', $undeclaredTags).' is not declared in tagOwners in the policy.');
            }
        };
    }
}
