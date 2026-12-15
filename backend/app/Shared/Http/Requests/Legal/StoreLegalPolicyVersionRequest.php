<?php

namespace App\Shared\Http\Requests\Legal;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLegalPolicyVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() === true
            && $this->user()?->email_verified_at !== null
            && $this->user()->hasRole('super_admin');
    }

    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z][a-z0-9_]*$/',
            ],

            'name_ar' => [
                'required', 'string', 'max:150',
            ],

            'name_en' => [
                'required', 'string', 'max:150',
            ],

            'policy_type' => [
                'required',
                Rule::in([
                    'terms',
                    'privacy',
                    'cookies',
                    'refund',
                    'partner_agreement',
                    'other',
                ]),
            ],

            'requires_acceptance' => [
                'required', 'boolean',
            ],

            'requires_reacceptance' => [
                'required', 'boolean',
            ],

            'translations' => [
                'required', 'array:ar,en',
            ],

            'translations.ar' => [
                'required', 'array:title,content',
            ],

            'translations.en' => [
                'required', 'array:title,content',
            ],

            'translations.*.title' => [
                'required', 'string', 'max:255',
            ],

            'translations.*.content' => [
                'required', 'string', 'max:200000',
            ],

            'public_id' => ['prohibited'],
            'version' => ['prohibited'],
            'status' => ['prohibited'],
            'published_by_user_id' => ['prohibited'],
            'published_at' => ['prohibited'],
            'content_checksum' => ['prohibited'],
        ];
    }
}