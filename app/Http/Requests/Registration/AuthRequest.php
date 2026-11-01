<?php

namespace App\Http\Requests\Registration;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AuthRequest extends FormRequest
{
    private const string AUTH_ID_PATTERN = 'hskey-authreq-[A-Za-z0-9_-]{24}';

    /**
     * Pull the auth ID out of whatever was pasted, so the whole link or command
     * a device shows works as well as the ID alone.
     */
    protected function prepareForValidation(): void
    {
        $pasted = $this->string('authId')->trim()->toString();

        if (preg_match('/'.self::AUTH_ID_PATTERN.'/', $pasted, $match) === 1) {
            $this->merge(['authId' => $match[0]]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'authId' => ['required', 'string', 'regex:/^'.self::AUTH_ID_PATTERN.'$/'],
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
            'authId.regex' => 'Paste the link the device showed, or the auth ID in it. It starts with hskey-authreq-.',
        ];
    }
}
