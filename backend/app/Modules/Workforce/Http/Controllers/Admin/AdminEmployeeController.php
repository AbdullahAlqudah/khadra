<?php

namespace App\Modules\Workforce\Http\Controllers\Admin;

use App\Modules\Workforce\Services\AdminEmployeeService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminEmployeeController
{
    public function __construct(
        private readonly AdminEmployeeService $employees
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

    public function index(Request $request)
    {
        $this->authorize($request, 'view');

        $data = $request->validate([
            'organization_public_id' => ['required', 'ulid'],
            'search' => ['nullable', 'string', 'max:150'],
            'status' => [
                'nullable',
                Rule::in(['active', 'suspended', 'terminated']),
            ],
            'employment_type' => [
                'nullable',
                Rule::in([
                    'full_time',
                    'part_time',
                    'contract',
                    'temporary',
                ]),
            ],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $result = $this->employees->index(
            $data['organization_public_id'],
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
        string $publicId
    ) {
        $this->authorize($request, 'view');

        return ApiResponse::success(
            $this->employees->show(
                $organizationPublicId,
                $publicId
            )
        );
    }

    public function store(Request $request)
    {
        $this->authorize($request, 'create');

        $data = $request->validate([
            'organization_public_id' => ['required', 'ulid'],
            'organization_member_id' => [
                'required',
                'integer',
                'min:1',
            ],
            'employee_number' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9_-]+$/',
                'unique:employees,employee_number',
            ],
            'employment_type' => [
                'required',
                Rule::in([
                    'full_time',
                    'part_time',
                    'contract',
                    'temporary',
                ]),
            ],
            'hire_date' => ['required', 'date'],
            'probation_end_date' => [
                'nullable',
                'date',
                'after_or_equal:hire_date',
            ],
        ]);

        return ApiResponse::success(
            $this->employees->store(
                $request,
                $data['organization_public_id'],
                $data
            ),
            'Employee created successfully.',
            201
        );
    }

    public function update(
        Request $request,
        string $organizationPublicId,
        string $publicId
    ) {
        $this->authorize($request, 'update');

        $data = $request->validate([
            'employee_number' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('employees', 'employee_number')
                    ->ignore(
                        \Illuminate\Support\Facades\DB::table('employees')
                            ->where('public_id', $publicId)
                            ->value('id')
                    ),
            ],
            'employment_type' => [
                'required',
                Rule::in([
                    'full_time',
                    'part_time',
                    'contract',
                    'temporary',
                ]),
            ],
            'hire_date' => ['required', 'date'],
            'probation_end_date' => [
                'nullable',
                'date',
                'after_or_equal:hire_date',
            ],
        ]);

        return ApiResponse::success(
            $this->employees->update(
                $organizationPublicId,
                $publicId,
                $data
            )
        );
    }

    public function changeStatus(
        Request $request,
        string $organizationPublicId,
        string $publicId
    ) {
        $this->authorize($request, 'update');

        $data = $request->validate([
            'status' => [
                'required',
                Rule::in(['active', 'suspended', 'terminated']),
            ],
            'termination_date' => [
                'required_if:status,terminated',
                'nullable',
                'date',
            ],
            'reason' => ['nullable', 'string', 'max:5000'],
        ]);

        return ApiResponse::success(
            $this->employees->changeStatus(
                $request,
                $organizationPublicId,
                $publicId,
                $data
            )
        );
    }
}
