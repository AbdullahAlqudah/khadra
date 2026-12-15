<?php

namespace App\Modules\Workforce\Http\Controllers\Admin;

use App\Modules\Workforce\Enums\AttendanceStatus;
use App\Modules\Workforce\Services\AdminAttendanceService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminAttendanceController
{
    public function __construct(
        private readonly AdminAttendanceService $attendance
    ) {}

    private function authorize(Request $request, string $permission): void
    {
        abort_unless(
            $request->user()->can('attendance.view')
                && $request->user()->can($permission),
            403
        );
    }

    private function attendancePayload(object $record): array
    {
        return Arr::except((array) $record, [
            'check_in_latitude',
            'check_in_longitude',
            'check_out_latitude',
            'check_out_longitude',
        ]);
    }

    public function index(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId
    ) {
        $this->authorize($request, 'attendance.view');

        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'status' => [
                'nullable',
                Rule::in(AttendanceStatus::values()),
            ],
            'source' => ['nullable', 'string', 'max:30'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $result = $this->attendance->index(
            $organizationPublicId,
            $employeePublicId,
            $data
        );

        return ApiResponse::success(
            array_map($this->attendancePayload(...), $result['items']),
            'Attendance records retrieved successfully.',
            meta: $result['meta']
        );
    }

    public function show(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId,
        int $attendanceId
    ) {
        $this->authorize($request, 'attendance.view');

        return ApiResponse::success(
            $this->attendancePayload($this->attendance->show(
                $organizationPublicId,
                $employeePublicId,
                $attendanceId
            )),
            'Attendance record retrieved successfully.'
        );
    }

    public function checkIn(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId
    ) {
        $this->authorize($request, 'attendance.create');

        $data = $request->validate([
            'work_date' => ['required', 'date_format:Y-m-d'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'source' => [
                'nullable',
                Rule::in(['manual', 'mobile', 'web', 'device']),
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        return ApiResponse::success(
            $this->attendancePayload($this->attendance->checkIn(
                $organizationPublicId,
                $employeePublicId,
                $data,
                (int) $request->user()->id
            )),
            'Employee check-in recorded successfully.',
            201
        );
    }

    public function checkOut(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId,
        int $attendanceId
    ) {
        $this->authorize($request, 'attendance.update');

        $data = $request->validate([
            'break_minutes' => [
                'required',
                'integer',
                'min:0',
                'max:1440',
            ],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        return ApiResponse::success(
            $this->attendancePayload($this->attendance->checkOut(
                $organizationPublicId,
                $employeePublicId,
                $attendanceId,
                $data,
                (int) $request->user()->id
            )),
            'Employee check-out recorded successfully.'
        );
    }

    public function approve(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId,
        int $attendanceId
    ) {
        $this->authorize($request, 'attendance.approve');

        return ApiResponse::success(
            $this->attendancePayload($this->attendance->approve(
                $organizationPublicId,
                $employeePublicId,
                $attendanceId,
                (int) $request->user()->id
            )),
            'Attendance approved successfully.'
        );
    }

    public function reject(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId,
        int $attendanceId
    ) {
        $this->authorize($request, 'attendance.approve');

        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        return ApiResponse::success(
            $this->attendancePayload($this->attendance->reject(
                $organizationPublicId,
                $employeePublicId,
                $attendanceId,
                (int) $request->user()->id,
                $data['reason']
            )),
            'Attendance rejected successfully.'
        );
    }
}
