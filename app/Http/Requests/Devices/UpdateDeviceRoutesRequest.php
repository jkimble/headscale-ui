<?php

namespace App\Http\Requests\Devices;

use App\Rules\Cidr;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDeviceRoutesRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'routes' => ['present', 'array'],
            'routes.*' => ['required', 'string', 'distinct', new Cidr],
        ];
    }
}
