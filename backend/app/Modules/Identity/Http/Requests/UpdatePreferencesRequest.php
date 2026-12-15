<?php

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() === true;
    }

    public function rules(): array
    {
        return [
            'language_id' => [
                'sometimes',
                'required',
                'integer',

                Rule::exists('languages', 'id')
                    ->where('is_active', true),
            ],

            'currency_id' => [
                'sometimes',
                'required',
                'integer',

                Rule::exists('currencies', 'id')
                    ->where('is_active', true),
            ],

            'timezone' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                'timezone',
            ],

            'theme' => [
                'sometimes',
                'required',

                Rule::in([
                    'light',
                    'dark',
                    'system',
                ]),
            ],

            'email_notifications' => [
                'sometimes',
                'required',
                'boolean',
            ],

            'sms_notifications' => [
                'sometimes',
                'required',
                'boolean',
            ],

            'push_notifications' => [
                'sometimes',
                'required',
                'boolean',
            ],

            'user_id' => ['prohibited'],

            'preferences' => ['prohibited'],
        ];
    }
}