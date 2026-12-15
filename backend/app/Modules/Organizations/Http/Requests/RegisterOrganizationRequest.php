<?php

namespace App\Modules\Organizations\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterOrganizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() === true &&
            $this->user()?->email_verified_at !== null;
    }

    public function rules(): array
    {
        return [
            'legal_name' => [
                'required',
                'string',
                'min:2',
                'max:255',
            ],

            'commercial_name' => [
                'nullable',
                'string',
                'max:255',
            ],

            'registration_number' => [
                'required',
                'string',
                'max:100',

                Rule::unique(
                    'organizations',
                    'registration_number'
                )->where(
                    'country_id',
                    $this->input('country_id')
                ),
            ],

            'tax_number' => [
                'nullable',
                'string',
                'max:100',
            ],

            'legal_structure' => [
                'nullable',
                'string',
                'max:50',
            ],

            'country_id' => [
                'required',
                'integer',

                Rule::exists('countries', 'id')
                    ->where('is_active', true),
            ],

            'business_email' => [
                'required',
                'email',
                'max:255',
            ],

            'business_phone' => [
                'nullable',
                'string',
                'regex:/^\+[1-9][0-9]{7,14}$/',
            ],

            'organization_kind' => [
                'required',
                Rule::in(['company']),
            ],

            'register_as_customer' => [
                'required',
                'boolean',
            ],

            'register_as_partner' => [
                'required',
                'boolean',
            ],

            'activities' => [
                'required_if:register_as_partner,true',
                'prohibited_if:register_as_partner,false',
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

            'membership_role' => ['prohibited'],

            'user_id' => ['prohibited'],

            'role' => ['prohibited'],

            'public_id' => ['prohibited'],
        ];
    }
}