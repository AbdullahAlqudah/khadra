<?php

namespace App\Modules\Identity\Verification\Http\Requests;

use App\Modules\Identity\Verification\Enums\VerificationTargetType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() === true
            && $this->user()?->email_verified_at !== null;
    }

    public function rules(): array
    {
        return [
            'verification_type' => [
                'required',
                'string',
                'max:50',

                Rule::exists('verification_types', 'code')
                    ->where('is_active', true),
            ],

            'target_type' => [
                'required',

                Rule::in(
                    VerificationTargetType::values()
                ),
            ],

            'target_public_id' => [
                'required',
                'string',
                'ulid',
            ],

            'applicant_notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'status' => ['prohibited'],
            'request_number' => ['prohibited'],
            'user_id' => ['prohibited'],
            'organization_id' => ['prohibited'],
            'partner_id' => ['prohibited'],
            'partner_activity_id' => ['prohibited'],
            'submitted_by_user_id' => ['prohibited'],
            'assigned_to_user_id' => ['prohibited'],
            'resolved_at' => ['prohibited'],
            'expires_at' => ['prohibited'],
        ];
    }
}