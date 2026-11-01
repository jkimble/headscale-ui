<?php

namespace App\Http\Requests\Routes;

use App\Rules\Cidr;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RouteChangeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nodeId' => ['required', 'string', 'regex:/^\d+$/'],
            'route' => ['required', 'string', new Cidr],
        ];
    }
}
