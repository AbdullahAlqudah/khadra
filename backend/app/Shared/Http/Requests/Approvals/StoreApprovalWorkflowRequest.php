<?php

namespace App\Shared\Http\Requests\Approvals;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreApprovalWorkflowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() === true
            && $this->user()?->email_verified_at !== null
            && $this->user()->hasRole('super_admin')
            && $this->user()->can('approvals.create');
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

            'module' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z][a-z0-9_]*$/',
            ],

            'name_ar' => ['required', 'string', 'max:150'],

            'name_en' => ['required', 'string', 'max:150'],

            'steps' => ['required', 'array', 'min:1', 'max:20'],

            'steps.*' => [
                'required',
                'array:name_ar,name_en,required_role_id,required_permission_id,scope_type,required_approvals,timeout_hours',
            ],

            'steps.*.name_ar' => [
                'required', 'string', 'max:150',
            ],

            'steps.*.name_en' => [
                'required', 'string', 'max:150',
            ],

            'steps.*.required_role_id' => [
                'nullable',
                'integer',
                Rule::exists('roles', 'id')
                    ->where('guard_name', 'web'),
            ],

            'steps.*.required_permission_id' => [
                'nullable',
                'integer',
                Rule::exists('permissions', 'id')
                    ->where('guard_name', 'web'),
            ],

            'steps.*.scope_type' => [
                'required',
                Rule::in(['global', 'organization']),
            ],

            'steps.*.required_approvals' => [
                'required', 'integer', 'min:1', 'max:20',
            ],

            'steps.*.timeout_hours' => [
                'nullable', 'integer', 'min:1', 'max:720',
            ],

            'allow_self_approval' => ['prohibited'],
            'published_by_user_id' => ['prohibited'],
            'published_at' => ['prohibited'],
            'version' => ['prohibited'],
            'status' => ['prohibited'],
            'conditions' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $steps = $this->input('steps', []);

            if (!is_array($steps)) {
                return;
            }

            foreach ($steps as $index => $step) {
                if (!is_array($step)) {
                    continue;
                }

                if (
                    empty($step['required_role_id'])
                    && empty($step['required_permission_id'])
                ) {
                    $validator->errors()->add(
                        "steps.{$index}.required_role_id",
                        'Each step requires a role or permission.'
                    );
                }
            }
        });
    }
}