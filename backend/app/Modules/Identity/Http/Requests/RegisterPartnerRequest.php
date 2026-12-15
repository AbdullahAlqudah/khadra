<?php

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterPartnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() === true
            && $this->user()->isBusinessAccount();
    }

    public function rules(): array
    {
        return [
            'activities' => [
                'required',
                'array',
                'min:1',
                'max:5',
            ],

            'activities.*' => [
                'required',
                'string',
                'distinct',

                Rule::in([
                    'supplier',
                    'nursery',
                    'service_provider',
                    'marketplace_seller',
                    'agricultural_expert',
                ]),

                Rule::exists('activities', 'code')
                    ->where('is_active', true),
            ],

            'status' => ['prohibited'],

            'verification_status' => ['prohibited'],

            'approval_status' => ['prohibited'],

            'role' => ['prohibited'],

            'user_id' => ['prohibited'],

            'organization_id' => ['prohibited'],

            'partner_number' => ['prohibited'],
        ];
    }
}