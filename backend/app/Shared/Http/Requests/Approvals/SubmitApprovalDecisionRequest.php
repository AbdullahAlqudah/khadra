<?php

namespace App\Shared\Http\Requests\Approvals;

use App\Models\User;
use App\Shared\Enums\Approvals\ApprovalDecision;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitApprovalDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User
            && $user->isActive()
            && $user->email_verified_at !== null;
    }

    public function rules(): array
    {
        return [
            'decision' => [
                'required',
                Rule::enum(ApprovalDecision::class),
            ],

            'notes' => [
                'required_if:decision,rejected,changes_requested',
                'nullable',
                'string',
                'max:5000',
            ],

            'decided_by_user_id' => ['prohibited'],
            'approval_request_step_id' => ['prohibited'],
            'status' => ['prohibited'],
            'subject_id' => ['prohibited'],
            'organization_id' => ['prohibited'],
            'scope_type' => ['prohibited'],
            'role_id' => ['prohibited'],
        ];
    }
}