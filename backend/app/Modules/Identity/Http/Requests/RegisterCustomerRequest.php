<?php

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge([
                'email' => Str::lower(trim($this->email)),
            ]);
        }

        if (is_string($this->name)) {
            $this->merge([
                'name' => trim($this->name),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:150',
            ],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
            ],

            'phone' => [
                'nullable',
                'string',
                'regex:/^\+[1-9][0-9]{7,14}$/',
                'unique:users,phone',
            ],

            'password' => [
                'required',
                'string',
                'max:72',
                'confirmed',
                Password::min(12)
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],

            'consents' => [
                'sometimes',
                'array',
                'max:50',
            ],

            'consents.*' => [
                'required',
                'array:policy_public_id,language,decision,content_checksum',
            ],

            'consents.*.policy_public_id' => [
                'required',
                'ulid',
                'distinct',
            ],

            'consents.*.language' => [
                'required',
                Rule::in(['ar', 'en']),
            ],

            'consents.*.decision' => [
                'required',
                Rule::in(['accepted']),
            ],

            'consents.*.content_checksum' => [
                'required',
                'string',
                'regex:/^[a-f0-9]{64}$/',
            ],

            'role' => ['prohibited'],
            'roles' => ['prohibited'],
            'permissions' => ['prohibited'],
            'status' => ['prohibited'],
            'user_id' => ['prohibited'],
            'organization_id' => ['prohibited'],
            'customer_number' => ['prohibited'],
        ];
    }
}
