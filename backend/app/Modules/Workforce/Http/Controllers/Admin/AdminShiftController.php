<?php
namespace App\Modules\Workforce\Http\Controllers\Admin;

use App\Modules\Workforce\Services\AdminShiftService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminShiftController
{
    public function __construct(
        private readonly AdminShiftService $shifts
    ) {}

    private function authorize(
        Request $request,
        string $permission
    ): void {
        abort_unless(
            $request->user()->can('shifts.view')
                && $request->user()->can($permission),
            403
        );
    }

    public function index(
        Request $request,
        string $organizationPublicId
    ) {
        $this->authorize($request, 'shifts.view');

        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $result = $this->shifts->index(
            $organizationPublicId,
            $data
        );

        return ApiResponse::success(
            $result['items'],
            'Shifts retrieved successfully.',
            meta: $result['meta']
        );
    }

    public function show(
        Request $request,
        string $organizationPublicId,
        int $shiftId
    ) {
        $this->authorize($request, 'shifts.view');

        return ApiResponse::success(
            $this->shifts->show(
                $organizationPublicId,
                $shiftId
            ),
            'Shift retrieved successfully.'
        );
    }

    public function store(
        Request $request,
        string $organizationPublicId
    ) {
        $this->authorize($request, 'shifts.create');

        $data = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9_-]+$/',
            ],
            'name_ar' => ['required', 'string', 'max:100'],
            'name_en' => ['required', 'string', 'max:100'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'timezone' => [
                'required',
                'string',
                'timezone',
                'max:100',
            ],
            'break_minutes' => [
                'required',
                'integer',
                'min:0',
                'max:1440',
            ],
            'grace_period_minutes' => [
                'required',
                'integer',
                'min:0',
                'max:1440',
            ],
            'crosses_midnight' => [
                'required',
                'boolean',
            ],
        ]);

        return ApiResponse::success(
            $this->shifts->store(
                $organizationPublicId,
                $data
            ),
            'Shift created successfully.',
            201
        );
    }

    public function update(
        Request $request,
        string $organizationPublicId,
        int $shiftId
    ) {
        $this->authorize($request, 'shifts.update');

        $data = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9_-]+$/',
            ],
            'name_ar' => ['required', 'string', 'max:100'],
            'name_en' => ['required', 'string', 'max:100'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'timezone' => [
                'required',
                'string',
                'timezone',
                'max:100',
            ],
            'break_minutes' => [
                'required',
                'integer',
                'min:0',
                'max:1440',
            ],
            'grace_period_minutes' => [
                'required',
                'integer',
                'min:0',
                'max:1440',
            ],
            'crosses_midnight' => [
                'required',
                'boolean',
            ],
        ]);

        return ApiResponse::success(
            $this->shifts->update(
                $organizationPublicId,
                $shiftId,
                $data
            ),
            'Shift updated successfully.'
        );
    }

    public function changeStatus(
        Request $request,
        string $organizationPublicId,
        int $shiftId
    ) {
        $this->authorize($request, 'shifts.update');

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        return ApiResponse::success(
            $this->shifts->changeStatus(
                $organizationPublicId,
                $shiftId,
                (bool) $data['is_active']
            ),
            'Shift status updated successfully.'
        );
    }
}
