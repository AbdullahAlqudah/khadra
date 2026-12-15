<?php

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TwoFactorChallengeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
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