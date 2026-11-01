<?php

namespace App\Http\Requests\Policy;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdatePolicyRequest extends CheckPolicyRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'baseUpdatedAt' => ['nullable', 'string'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
