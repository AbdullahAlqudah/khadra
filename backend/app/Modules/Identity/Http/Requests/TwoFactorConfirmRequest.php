<?php

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TwoFactorConfirmRequest extends FormRequest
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
                'required',
                'string',
                'regex:/^[0-9]{6}$/D',
            ],
        ];
    }
}