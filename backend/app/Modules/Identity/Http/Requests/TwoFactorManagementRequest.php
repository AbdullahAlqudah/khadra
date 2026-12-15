<?php

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TwoFactorManagementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() === true;
    }

    public function rules(): array
    {
        return [
            'password' => [
                'required',
                'string',
                'max:255',
                'current_password:web',
            ],

            'code' => [
                'required_without:recovery_code',
                'prohibits:recovery_code',
                'nullable',
                'string',
                'regex:/^[0-9]{6}$/D',
            ],

            'recovery_code' => [
                'required_without:code',
                'prohibits:code',
                'nullable',
                'string',
                'max:32',
            ],
        ];
    }
}