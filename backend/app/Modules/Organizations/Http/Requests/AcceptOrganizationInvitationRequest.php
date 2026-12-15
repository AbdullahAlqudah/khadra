<?php

namespace App\Modules\Organizations\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AcceptOrganizationInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() === true
            && $this->user()?->email_verified_at !== null;
    }

    public function rules(): array
    {
        return [
            'token' => [
                'required',
                'string',
                'regex:/^[a-f0-9]{64}$/',
            ],
        ];
    }
}