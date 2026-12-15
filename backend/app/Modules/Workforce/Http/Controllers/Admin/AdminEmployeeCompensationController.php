<?php

namespace App\Modules\Workforce\Http\Controllers\Admin;

use App\Modules\Workforce\Enums\PaymentFrequency;
use App\Modules\Workforce\Services\AdminEmployeeCompensationService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminEmployeeCompensationController
{
    public function __construct(
        private readonly AdminEmployeeCompensationService $compensations
    ) {}

    private function authorize(
        Request $request,
        string $permission
    ): void {
        abort_unless(
            $request->user()->can('employees.view')
                && $request->user()->can($permission),
            403
        );
    }

    public function index(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId
    ) {
        $this->authorize($request, 'employees.view');

        $data = $request->validate([
            'compensation_type' => [
                'nullable',
                'string',
                'max:30',
            ],
            'payment_frequency' => [
                'nullable',
                Rule::in(PaymentFrequency::values()),
            ],
            'approval_status' => [
                'nullable',
                Rule::in(['approved', 'pending']),
            ],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $result = $this->compensations->index(
            $organizationPublicId,
            $employeePublicId,
            $data
        );

        return ApiResponse::success(
            $result['items'],
            'Employee compensation records retrieved successfully.',
            meta: $result['meta']
        );
    }

    public function show(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId,
        int $compensationId
    ) {
        $this->authorize($request, 'employees.view');

        return ApiResponse::success(
            $this->compensations->show(
                $organizationPublicId,
                $employeePublicId,
                $compensationId
            ),
            'Employee compensation retrieved successfully.'
        );
    }

    public function store(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId
    ) {
        $this->authorize($request, 'employees.create');

        $data = $request->validate([
            'currency_id' => [
                'required',
                'integer',
                'exists:currencies,id',
            ],
            'compensation_type' => [
                'required',
                'string',
                'max:30',
            ],
            'base_amount' => [
                'required',
                'numeric',
                'min:0',
                'decimal:0,3',
            ],
            'payment_frequency' => [
                'required',
                Rule::in(PaymentFrequency::values()),
            ],
            'effective_from' => [
                'required',
                'date',
            ],
            'effective_until' => [
                'nullable',
                'date',
                'after_or_equal:effective_from',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        return ApiResponse::success(
            $this->compensations->store(
                $organizationPublicId,
                $employeePublicId,
                $data
            ),
            'Employee compensation created and submitted for approval.',
            201
        );
    }

    public function update(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId,
        int $compensationId
    ) {
        $this->authorize($request, 'employees.update');

        $data = $request->validate([
            'currency_id' => [
                'required',
                'integer',
                'exists:currencies,id',
            ],
            'compensation_type' => [
                'required',
                'string',
                'max:30',
            ],
            'base_amount' => [
                'required',
                'numeric',
                'min:0',
                'decimal:0,3',
            ],
            'payment_frequency' => [
                'required',
                Rule::in(PaymentFrequency::values()),
            ],
            'effective_from' => [
                'required',
                'date',
            ],
            'effective_until' => [
                'nullable',
                'date',
                'after_or_equal:effective_from',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        return ApiResponse::success(
            $this->compensations->update(
                $organizationPublicId,
                $employeePublicId,
                $compensationId,
                $data
            ),
            'Employee compensation updated successfully.'
        );
    }

    public function approve(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId,
        int $compensationId
    ) {
        $this->authorize($request, 'employees.approve');

        return ApiResponse::success(
            $this->compensations->approve(
                $organizationPublicId,
                $employeePublicId,
                $compensationId,
                (int) $request->user()->id
            ),
            'Employee compensation approved successfully.'
        );
    }
}
