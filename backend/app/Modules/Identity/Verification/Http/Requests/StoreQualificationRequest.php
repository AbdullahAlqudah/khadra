<?php

namespace App\Modules\Identity\Verification\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreQualificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() === true
            && $this->user()?->email_verified_at !== null;
    }

    public function rules(): array
    {
        return [
            'specialization_id' => [
                'nullable',
                'integer',
                Rule::exists('specializations', 'id')
                    ->where('is_active', true),
            ],

            'qualification_type' => [
                'required',
                Rule::in([
                    'academic_degree',
                    'professional_certificate',
                    'professional_license',
                    'training_certificate',
                    'other',
                ]),
            ],

            'title_ar' => [
                'required',
                'string',
                'max:255',
            ],

            'title_en' => [
                'nullable',
                'string',
                'max:255',
            ],

            'issuing_institution' => [
                'required',
                'string',
                'max:255',
            ],

            'certificate_number' => [
                'nullable',
                'string',
                'max:255',
            ],

            'issued_at' => [
                'nullable',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],

            'expires_at' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:today',
            ],

            'user_id' => ['prohibited'],
            'public_id' => ['prohibited'],
            'verification_status' => ['prohibited'],
            'verification_request_id' => ['prohibited'],
            'media_file_id' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (
                $this->filled('issued_at')
                && $this->filled('expires_at')
                && $this->input('expires_at')
                < $this->input('issued_at')
            ) {
                $validator->errors()->add(
                    'expires_at',
                    'Expiry date must not precede the issue date.'
                );
            }
        });
    }
}
