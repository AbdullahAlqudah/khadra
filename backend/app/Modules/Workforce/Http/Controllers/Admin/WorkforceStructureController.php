<?php

namespace App\Modules\Workforce\Http\Controllers\Admin;

use App\Modules\Workforce\Services\WorkforceStructureService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WorkforceStructureController
{
    public function __construct(
        private readonly WorkforceStructureService $structure
    ) {}

    private function module(Request $request): string
    {
        $module = $request->route('module');

        abort_unless(
            in_array(
                $module,
                ['departments', 'positions', 'branches'],
                true
            ),
            404
        );

        return $module;
    }

    private function permissionModule(string $module): string
    {
        return $module === 'branches'
            ? 'organizations'
            : $module;
    }

    private function authorize(
        Request $request,
        string $module,
        string $action
    ): void {
        $permission = $this->permissionModule($module);

        abort_unless(
            $request->user()->can($permission . '.view')
            && $request->user()->can($permission . '.' . $action),
            403
        );
    }

    private function rules(string $module): array
    {
        $code = [
            'required',
            'string',
            'max:50',
            'regex:/^[A-Za-z0-9_-]+$/',
        ];

        $descriptions = [
            'description_ar' => [
                'nullable', 'string', 'max:5000',
            ],
            'description_en' => [
                'nullable', 'string', 'max:5000',
            ],
        ];

        return match ($module) {
            'departments' => [
                'code' => $code,
                'name_ar' => ['required', 'string', 'max:150'],
                'name_en' => ['required', 'string', 'max:150'],
                'parent_public_id' => ['nullable', 'ulid'],
                ...$descriptions,
            ],

            'positions' => [
                'code' => $code,
                'department_public_id' => ['required', 'ulid'],
                'title_ar' => ['required', 'string', 'max:150'],
                'title_en' => ['required', 'string', 'max:150'],
                'job_level' => ['nullable', 'string', 'max:30'],
                'is_managerial' => ['required', 'boolean'],
                ...$descriptions,
            ],

            'branches' => [
                'branch_code' => $code,
                'name_ar' => ['required', 'string', 'max:150'],
                'name_en' => ['nullable', 'string', 'max:150'],

                'branch_type' => [
                    'required',
                    Rule::in([
                        'office',
                        'warehouse',
                        'nursery',
                        'retail',
                        'service_center',
                        'other',
                    ]),
                ],

                'phone' => ['nullable', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:255'],
                'is_headquarters' => ['required', 'boolean'],
            ],
        };
    }

    public function index(Request $request)
    {
        $module = $this->module($request);

        $this->authorize($request, $module, 'view');

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'active' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $result = $this->structure->index(
            $module,
            $filters
        );

        return ApiResponse::success(
            $result['items'],
            meta: $result['meta']
        );
    }

    public function show(
        Request $request,
        string $module,
        string $publicId
    ) {
        $this->authorize($request, $module, 'view');

        return ApiResponse::success(
            $this->structure->show($module, $publicId)
        );
    }

    public function store(Request $request)
    {
        $module = $this->module($request);

        $this->authorize($request, $module, 'create');

        $data = $request->validate(
            $this->rules($module)
        );

        return ApiResponse::success(
            $this->structure->save(
                $request,
                $module,
                $data
            ),
            status: 201
        );
    }

    public function update(
        Request $request,
        string $module,
        string $publicId
    ) {
        $this->authorize($request, $module, 'update');

        $data = $request->validate(
            $this->rules($module)
        );

        return ApiResponse::success(
            $this->structure->save(
                $request,
                $module,
                $data,
                $publicId
            )
        );
    }

    public function changeStatus(
        Request $request,
        string $module,
        string $publicId
    ) {
        $this->authorize($request, $module, 'update');

        $data = $request->validate([
            'active' => ['required', 'boolean'],
        ]);

        return ApiResponse::success(
            $this->structure->changeStatus(
                $request,
                $module,
                $publicId,
                (bool) $data['active']
            )
        );
    }
}