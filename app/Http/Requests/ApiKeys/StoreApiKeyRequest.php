<?php

namespace App\Http\Requests\ApiKeys;

use App\Enums\KeyExpiryPreset;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApiKeyRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'expiry' => ['required', Rule::enum(KeyExpiryPreset::class)],
            'customExpiry' => [
                Rule::requiredIf($this->input('expiry') === KeyExpiryPreset::Custom->value),
                'nullable',
                'date',
                'after:now',
            ],
        ];
    }
}
