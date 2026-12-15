<?php
namespace App\Modules\Workforce\Http\Controllers\Admin;

use App\Modules\Workforce\Enums\ScheduleStatus;
use App\Modules\Workforce\Enums\ScheduleType;
use App\Modules\Workforce\Services\AdminEmployeeScheduleService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminEmployeeScheduleController
{
    public function __construct(
        private readonly AdminEmployeeScheduleService $schedules
    ) {}

    private function authorize(Request $request, string $permission): void
    {
        abort_unless(
            $request->user()->can('schedules.view')
                && $request->user()->can($permission),
            403
        );
    }

    private function rules(): array
    {
        return [
            'shift_id' => ['nullable', 'integer', 'min:1'],
            'branch_id' => ['nullable', 'integer', 'min:1'],
            'work_date' => ['required', 'date_format:Y-m-d'],
            'scheduled_start_at' => ['nullable', 'date'],
            'scheduled_end_at' => [
                'nullable',
                'date',
                'after:scheduled_start_at',
            ],
            'break_minutes' => [
                'required',
                'integer',
                'min:0',
                'max:1440',
            ],
            'schedule_type' => [
                'required',
                Rule::in(ScheduleType::values()),
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function index(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId
    ) {
        $this->authorize($request, 'schedules.view');

        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'schedule_type' => [
                'nullable',
                Rule::in(ScheduleType::values()),
            ],
            'status' => [
                'nullable',
                Rule::in(ScheduleStatus::values()),
            ],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $result = $this->schedules->index(
            $organizationPublicId,
            $employeePublicId,
            $data
        );

        return ApiResponse::success(
            $result['items'],
            'Employee schedules retrieved successfully.',
            meta: $result['meta']
        );
    }

    public function show(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId,
        int $scheduleId
    ) {
        $this->authorize($request, 'schedules.view');

        return ApiResponse::success(
            $this->schedules->show(
                $organizationPublicId,
                $employeePublicId,
                $scheduleId
            ),
            'Employee schedule retrieved successfully.'
        );
    }

    public function store(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId
    ) {
        $this->authorize($request, 'schedules.create');

        $data = $request->validate($this->rules());

        return ApiResponse::success(
            $this->schedules->store(
                $organizationPublicId,
                $employeePublicId,
                $data
            ),
            'Employee schedule created successfully.',
            201
        );
    }

    public function update(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId,
        int $scheduleId
    ) {
        $this->authorize($request, 'schedules.update');

        $data = $request->validate($this->rules());

        return ApiResponse::success(
            $this->schedules->update(
                $organizationPublicId,
                $employeePublicId,
                $scheduleId,
                $data
            ),
            'Employee schedule updated successfully.'
        );
    }

    public function cancel(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId,
        int $scheduleId
    ) {
        $this->authorize($request, 'schedules.update');

        return ApiResponse::success(
            $this->schedules->cancel(
                $organizationPublicId,
                $employeePublicId,
                $scheduleId
            ),
            'Employee schedule cancelled successfully.'
        );
    }
}
