<?php

namespace App\Http\Requests\Devices;

use App\Enums\NodeExpiryAction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExpireDeviceRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::enum(NodeExpiryAction::class)],
            'expiry' => [
                Rule::requiredIf($this->input('action') === NodeExpiryAction::SetDate->value),
                'nullable',
                'date',
                'after:now',
            ],
        ];
    }
}
