<?php

namespace App\Http\Requests\Devices;

use App\Concerns\ValidatesDeclaredTags;
use App\Enums\BulkNodeAction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BulkUpdateDeviceTagsRequest extends FormRequest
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
            'action' => ['required', Rule::in([BulkNodeAction::AddTag->value, BulkNodeAction::RemoveTag->value])],
            'tag' => ['required', 'string', self::TAG_FORMAT],
            'nodeIds' => ['required', 'array', 'min:1'],
            'nodeIds.*' => ['required', 'string', 'regex:/^\d+$/', 'distinct'],
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['tag.regex' => self::TAG_FORMAT_MESSAGE];
    }

    /**
     * Get the "after" validation callables for the request. Removing a tag needs
     * no check, so that a tag dropped from the policy can still be cleaned up.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        if ($this->input('action') !== BulkNodeAction::AddTag->value) {
            return [];
        }

        return [$this->rejectUndeclaredTags('tag', fn (): array => [$this->string('tag')->toString()])];
    }
}
