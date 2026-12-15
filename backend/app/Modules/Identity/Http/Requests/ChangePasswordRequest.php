<?php

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() === true;
    }

    public function rules(): array
    {
        return [
            'current_password' => [
                'required',
                'string',
                'max:255',
            ],

            'password' => [
                'required',
                'string',
                'confirmed',
                'different:current_password',

                Password::min(12)
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),

                function ($attribute, $value, $fail) {
                    if (strlen($value) > 72) {
                        $fail(
                            'The password must not exceed 72 bytes.'
                        );
                    }
                },
            ],

            'code' => [
                'nullable',
                'string',
                'regex:/^[0-9]{6}$/',
                'prohibits:recovery_code',
            ],

            'recovery_code' => [
                'nullable',
                'string',
                'max:32',
                'prohibits:code',
            ],
        ];
    }
}