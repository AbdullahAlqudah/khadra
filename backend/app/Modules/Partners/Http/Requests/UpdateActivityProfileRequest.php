<?php

namespace App\Modules\Partners\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateActivityProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() === true
            && $this->user()?->email_verified_at !== null;
    }

    public function rules(): array
    {
        $rules = [
            'description_ar' => [
                'sometimes',
                'nullable',
                'string',
                'max:5000',
            ],

            'description_en' => [
                'sometimes',
                'nullable',
                'string',
                'max:5000',
            ],

            'partner_id' => ['prohibited'],
            'partner_activity_id' => ['prohibited'],
            'status' => ['prohibited'],
            'approval_status' => ['prohibited'],
            'verification_status' => ['prohibited'],
            'approved_by_user_id' => ['prohibited'],
            'license_expires_at' => ['prohibited'],
        ];

        $type = $this->route('profileType');

        $specificRules = match ($type) {
            'supplier' => [
                'supplier_type' => [
                    'sometimes',
                    'required',
                    Rule::in(['local', 'importer', 'both']),
                ],

                'default_lead_time_days' => [
                    'sometimes',
                    'nullable',
                    'integer',
                    'min:0',
                    'max:365',
                ],

                'default_payment_term_days' => [
                    'sometimes',
                    'required',
                    'integer',
                    'min:0',
                    'max:365',
                ],

                'supports_wholesale' => $this->booleanRules(),

                'supports_import' => $this->booleanRules(),

                'provides_delivery' => $this->booleanRules(),
            ],

            'nursery' => [
                'produces_plants' => $this->booleanRules(),

                'sells_retail' => $this->booleanRules(),

                'sells_wholesale' => $this->booleanRules(),

                'supports_custom_production' =>
                    $this->booleanRules(),

                'provides_delivery' => $this->booleanRules(),

                'allows_customer_visits' =>
                    $this->booleanRules(),
            ],

            'service_provider' => [
                'years_of_experience' => [
                    'sometimes',
                    'nullable',
                    'integer',
                    'min:0',
                    'max:80',
                ],

                'provides_on_site_services' =>
                    $this->booleanRules(),

                'provides_remote_services' =>
                    $this->booleanRules(),

                'supports_maintenance_contracts' =>
                    $this->booleanRules(),

                'supports_custom_quotations' =>
                    $this->booleanRules(),

                'supports_emergency_services' =>
                    $this->booleanRules(),
            ],

            default => [],
        };

        return array_merge($rules, $specificRules);
    }

    private function booleanRules(): array
    {
        return [
            'sometimes',
            'required',
            'boolean',
        ];
    }
}