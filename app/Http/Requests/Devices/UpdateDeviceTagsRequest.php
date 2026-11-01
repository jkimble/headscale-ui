<?php

namespace App\Http\Requests\Devices;

use App\Concerns\ValidatesDeclaredTags;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateDeviceTagsRequest extends FormRequest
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
            'tags' => ['present', 'array'],
            'tags.*' => ['required', 'string', 'distinct', self::TAG_FORMAT],
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['tags.*.regex' => self::TAG_FORMAT_MESSAGE];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [$this->rejectUndeclaredTags('tags', fn (): array => $this->array('tags'))];
    }
}
