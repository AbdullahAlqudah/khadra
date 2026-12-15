<?php

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge([
                'email' => Str::lower(
                    trim($this->email)
                ),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
            ],

            'token' => [
                'required',
                'string',
                'max:255',
            ],

            'password' => [
                'required',
                'string',
                'confirmed',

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
        ];
    }
}