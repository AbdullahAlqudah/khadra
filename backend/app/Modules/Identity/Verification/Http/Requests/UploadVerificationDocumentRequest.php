<?php

namespace App\Modules\Identity\Verification\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UploadVerificationDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() === true
            && $this->user()?->email_verified_at !== null;
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'extensions:pdf,jpg,jpeg,png',
                'max:10240',
            ],

            'document_type' => [
                'required',
                Rule::in([
                    'national_id',
                    'passport',
                    'organization_registration',
                    'commercial_registration',
                    'tax_certificate',
                    'professional_license',
                    'supplier_license',
                    'nursery_license',
                    'service_provider_license',
                    'academic_certificate',
                    'professional_certificate',
                    'authorization_letter',
                    'other',
                ]),
            ],

            'document_number' => [
                'nullable',
                'string',
                'max:255',
            ],

            'issuing_authority' => [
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

            'media_file_id' => ['prohibited'],
            'verification_request_id' => ['prohibited'],
            'uploaded_by_user_id' => ['prohibited'],
            'status' => ['prohibited'],
            'scan_status' => ['prohibited'],
            'visibility' => ['prohibited'],
            'disk' => ['prohibited'],
            'path' => ['prohibited'],
            'review_notes' => ['prohibited'],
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
