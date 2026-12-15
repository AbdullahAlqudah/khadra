<?php

namespace App\Modules\Identity\Verification\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveExpertProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() === true
            && $this->user()?->email_verified_at !== null;
    }

    public function rules(): array
    {
        return [
            'professional_title_ar' => [
                'required',
                'string',
                'max:150',
            ],

            'professional_title_en' => [
                'nullable',
                'string',
                'max:150',
            ],

            'bio_ar' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'bio_en' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'years_of_experience' => [
                'required',
                'integer',
                'min:0',
                'max:80',
            ],

            'offers_online_consultations' => [
                'required',
                'boolean',
            ],

            'offers_field_consultations' => [
                'required',
                'boolean',
            ],

            'specializations' => [
                'required',
                'array',
                'min:1',
                'max:10',
            ],

            'specializations.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('specializations', 'id')
                    ->where('is_active', true),
            ],

            'primary_specialization_id' => [
                'required',
                'integer',
                Rule::exists('specializations', 'id')
                    ->where('is_active', true),
            ],

            'user_id' => ['prohibited'],
            'public_id' => ['prohibited'],
            'verification_status' => ['prohibited'],
            'status' => ['prohibited'],
            'is_public' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $specializations = $this->input(
                'specializations',
                []
            );

            if (!is_array($specializations)) {
                return;
            }

            if (!in_array(
                (int) $this->input('primary_specialization_id'),
                array_map('intval', $specializations),
                true
            )) {
                $validator->errors()->add(
                    'primary_specialization_id',
                    'Primary specialization must be selected.'
                );
            }
        });
    }
}
