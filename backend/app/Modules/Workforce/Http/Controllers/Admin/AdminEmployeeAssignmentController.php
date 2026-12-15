<?php

namespace App\Modules\Workforce\Http\Controllers\Admin;

use App\Modules\Workforce\Services\AdminEmployeeAssignmentService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminEmployeeAssignmentController
{
    public function __construct(
        private readonly AdminEmployeeAssignmentService $assignments
    ) {}

    private function authorize(
        Request $request,
        string $action
    ): void {
        abort_unless(
            $request->user()->can('employees.view')
            && $request->user()->can('employees.' . $action),
            403
        );
    }

    public function index(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId
    ) {
        $this->authorize($request, 'view');

        $data = $request->validate([
            'status' => [
                'nullable',
                Rule::in(['active', 'inactive']),
            ],
            'is_primary' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $result = $this->assignments->index(
            $organizationPublicId,
            $employeePublicId,
            $data
        );

        return ApiResponse::success(
            $result['items'],
            meta: $result['meta']
        );
    }

    public function show(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId,
        int $assignmentId
    ) {
        $this->authorize($request, 'view');

        return ApiResponse::success(
            $this->assignments->show(
                $organizationPublicId,
                $employeePublicId,
                $assignmentId
            )
        );
    }

    public function store(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId
    ) {
        $this->authorize($request, 'create');

        $data = $request->validate([
            'position_public_id' => [
                'required',
                'string',
                'ulid',
            ],
            'branch_public_id' => [
                'nullable',
                'string',
                'ulid',
            ],
            'manager_public_id' => [
                'nullable',
                'string',
                'ulid',
            ],
            'starts_at' => [
                'required',
                'date',
            ],
            'ends_at' => [
                'nullable',
                'date',
                'after_or_equal:starts_at',
            ],
            'is_primary' => [
                'sometimes',
                'boolean',
            ],
        ]);

        return ApiResponse::success(
            $this->assignments->store(
                $organizationPublicId,
                $employeePublicId,
                $data
            ),
            'Employee assignment created successfully.',
            201
        );
    }

    public function update(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId,
        int $assignmentId
    ) {
        $this->authorize($request, 'update');

        $data = $request->validate([
            'position_public_id' => [
                'required',
                'string',
                'ulid',
            ],
            'branch_public_id' => [
                'nullable',
                'string',
                'ulid',
            ],
            'manager_public_id' => [
                'nullable',
                'string',
                'ulid',
            ],
            'starts_at' => [
                'required',
                'date',
            ],
            'ends_at' => [
                'nullable',
                'date',
                'after_or_equal:starts_at',
            ],
            'is_primary' => [
                'required',
                'boolean',
            ],
        ]);

        return ApiResponse::success(
            $this->assignments->update(
                $organizationPublicId,
                $employeePublicId,
                $assignmentId,
                $data
            ),
            'Employee assignment updated successfully.'
        );
    }

    public function end(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId,
        int $assignmentId
    ) {
        $this->authorize($request, 'update');

        $data = $request->validate([
            'ends_at' => [
                'required',
                'date',
            ],
        ]);

        return ApiResponse::success(
            $this->assignments->changeStatus(
                $organizationPublicId,
                $employeePublicId,
                $assignmentId,
                $data
            ),
            'Employee assignment ended successfully.'
        );
    }
}
