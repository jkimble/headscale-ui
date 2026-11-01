<?php

namespace App\Http\Requests\PreAuthKeys;

use App\Concerns\ValidatesDeclaredTags;
use App\Enums\KeyExpiryPreset;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePreAuthKeyRequest extends FormRequest
{
    use ValidatesDeclaredTags;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'userId' => [
                Rule::requiredIf($this->array('aclTags') === []),
                'nullable',
                'string',
                'regex:/^\d+$/',
            ],
            'reusable' => ['required', 'boolean'],
            'ephemeral' => ['required', 'boolean'],
            'expiry' => ['required', Rule::enum(KeyExpiryPreset::class)],
            'customExpiry' => [
                Rule::requiredIf($this->input('expiry') === KeyExpiryPreset::Custom->value),
                'nullable',
                'date',
                'after:now',
            ],
            'aclTags' => ['present', 'array'],
            'aclTags.*' => ['required', 'string', 'distinct', self::TAG_FORMAT],
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'userId.required' => 'Choose a user, or add ACL tags for a key that no user owns.',
            'aclTags.*.regex' => self::TAG_FORMAT_MESSAGE,
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [$this->rejectUndeclaredTags('aclTags', fn (): array => $this->array('aclTags'))];
    }
}
