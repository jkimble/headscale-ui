<?php

namespace App\Http\Requests\Devices;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BulkDeviceRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nodeIds' => ['required', 'array', 'min:1'],
            'nodeIds.*' => ['required', 'string', 'regex:/^\d+$/', 'distinct'],
        ];
    }
}
