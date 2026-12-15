<?php

namespace App\Modules\Workforce\Http\Controllers\Admin;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Workforce\Enums\WorkLogStatus;
use App\Modules\Workforce\Services\AdminWorkLogService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminWorkLogController
{
    public function __construct(private readonly AdminWorkLogService $workLogs) {}

    public function index(Request $request, Organization $organization, string $employeePublicId)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(WorkLogStatus::values())],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $employee = $this->workLogs->employee($organization, $employeePublicId);
        $records = $employee->workLogs()->orderByDesc('started_at')->orderByDesc('id');
        if (($filters['status'] ?? null) === WorkLogStatus::Pending->value) {
            $records->whereIn('status', [WorkLogStatus::Pending->value, 'submitted']);
        } elseif (!empty($filters['status'])) {
            $records->where('status', $filters['status']);
        }

        return ApiResponse::success($records->paginate(20));
    }

    public function save(Request $request, Organization $organization, string $employeePublicId, ?string $workLog = null)
    {
        $data = $request->validate([
            'team_public_id' => ['nullable', 'ulid'],
            'attendance_public_id' => ['nullable', 'ulid'],
            'work_type' => ['required', 'alpha_dash:ascii', 'max:50'],
            'started_at' => ['required', 'date'],
            'ended_at' => ['nullable', 'date', 'after:started_at'],
            'break_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'description' => ['nullable', 'string', 'max:5000'],
            'reference_type' => ['prohibited'],
            'reference_id' => ['prohibited'],
        ]);

        $employee = $this->workLogs->employee($organization, $employeePublicId);
        $record = $this->workLogs->saveDraft($organization, $employee, $data, $workLog);

        return ApiResponse::success($record, 'Work log saved.', $workLog === null ? 201 : 200);
    }

    public function submit(Request $request, Organization $organization, string $employeePublicId, string $workLog)
    {
        $employee = $this->workLogs->employee($organization, $employeePublicId);

        return ApiResponse::success($this->workLogs->transition(
            $organization, $employee, $workLog, WorkLogStatus::Pending, $request->user()->id
        ));
    }

    public function decide(Request $request, Organization $organization, string $employeePublicId, string $workLog)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([WorkLogStatus::Approved->value, WorkLogStatus::Rejected->value])],
            'reason' => ['required_if:status,rejected', 'nullable', 'string', 'max:1000'],
        ]);
        $employee = $this->workLogs->employee($organization, $employeePublicId);

        return ApiResponse::success($this->workLogs->transition(
            $organization, $employee, $workLog, WorkLogStatus::from($data['status']),
            $request->user()->id, $data['reason'] ?? null
        ));
    }
}
