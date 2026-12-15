<?php

namespace App\Modules\Identity\Verification\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() === true
            && $this->user()?->email_verified_at !== null
            && $this->user()->can('verifications.approve');
    }

    public function rules(): array
    {
        return [
            'decision' => [
                'required',
                Rule::in([
                    'approved',
                    'rejected',
                    'changes_requested',
                ]),
            ],

            'notes' => [
                'required_if:decision,rejected,changes_requested',
                'nullable',
                'string',
                'max:5000',
            ],

            'reviewer_user_id' => ['prohibited'],
            'status' => ['prohibited'],
            'resolved_at' => ['prohibited'],
            'expires_at' => ['prohibited'],
        ];
    }
}