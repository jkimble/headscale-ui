<?php

namespace App\Http\Requests\Routes;

use App\Rules\Cidr;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BulkApproveRoutesRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.nodeId' => ['required', 'string', 'regex:/^\d+$/'],
            'items.*.route' => ['required', 'string', new Cidr],
        ];
    }

    /**
     * Group the selected routes under the node each one belongs to.
     *
     * @return array<array-key, list<string>>
     */
    public function routesByNode(): array
    {
        $routesByNode = [];

        foreach ($this->validated('items') as $item) {
            $routesByNode[$item['nodeId']][] = $item['route'];
        }

        return $routesByNode;
    }
}
