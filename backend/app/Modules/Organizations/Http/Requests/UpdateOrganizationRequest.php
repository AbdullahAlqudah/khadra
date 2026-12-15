<?php

namespace App\Modules\Organizations\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrganizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() === true
            && $this->user()?->email_verified_at !== null;
    }

    public function rules(): array
    {
        return [
            'commercial_name' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],

            'business_email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
            ],

            'business_phone' => [
                'sometimes',
                'nullable',
                'string',
                'regex:/^\+[1-9][0-9]{7,14}$/',
            ],

            'legal_name' => ['prohibited'],
            'registration_number' => ['prohibited'],
            'tax_number' => ['prohibited'],
            'legal_structure' => ['prohibited'],
            'country_id' => ['prohibited'],
            'organization_kind' => ['prohibited'],
            'status' => ['prohibited'],
            'verification_status' => ['prohibited'],
            'membership_role' => ['prohibited'],
            'public_id' => ['prohibited'],
        ];
    }
}