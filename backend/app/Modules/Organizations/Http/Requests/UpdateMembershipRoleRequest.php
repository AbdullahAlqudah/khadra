<?php

namespace App\Modules\Organizations\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMembershipRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() === true
            && $this->user()?->email_verified_at !== null;
    }

    public function rules(): array
    {
        return [
            'membership_role' => [
                'required',
                Rule::in([
                    'owner',
                    'manager',
                    'member',
                ]),
            ],
        ];
    }
}