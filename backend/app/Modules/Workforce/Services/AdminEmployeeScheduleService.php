<?php
namespace App\Modules\Workforce\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminEmployeeScheduleService
{
    private function organization(string $publicId): object
    {
        $organization = DB::table('organizations')
            ->where('public_id', $publicId)
            ->whereNull('deleted_at')
            ->first();

        abort_unless($organization, 404);

        return $organization;
    }

    private function employee(int $organizationId, string $publicId): object
    {
        $employee = DB::table('employees as e')
            ->join('organization_members as m', 'm.id', '=', 'e.organization_member_id')
            ->where('e.public_id', $publicId)
            ->where('m.organization_id', $organizationId)
            ->where('m.status', 'active')
            ->whereNotNull('m.joined_at')
            ->whereNull('m.left_at')
            ->where('e.status', 'active')
            ->select('e.*')
            ->first();

        abort_unless($employee, 404);

        return $employee;
    }

    private function scheduleQuery(int $employeeId)
    {
        return DB::table('employee_schedules')
            ->where('employee_id', $employeeId);
    }

    private function shift(int $organizationId, ?int $shiftId): ?object
    {
        if ($shiftId === null) {
            return null;
        }

        $shift = DB::table('shifts')
            ->where('id', $shiftId)
            ->where('organization_id', $organizationId)
            ->where('is_active', true)
            ->first();

        if (!$shift) {
            throw ValidationException::withMessages([
                'shift_id' => 'The selected shift is not active in this organization.',
            ]);
        }

        return $shift;
    }

    private function branch(int $organizationId, ?int $branchId): ?object
    {
        if ($branchId === null) {
            return null;
        }

        $branch = DB::table('branches')
            ->where('id', $branchId)
            ->where('organization_id', $organizationId)
            ->whereNull('partner_id')
            ->whereNull('deleted_at')
            ->where('status', 'active')
            ->first();

        if (!$branch) {
            throw ValidationException::withMessages([
                'branch_id' => 'The selected branch is not active in this organization.',
            ]);
        }

        return $branch;
    }

    private function validateSchedule(
        int $employeeId,
        array $data,
        ?int $ignoreId = null
    ): void {
        $type = $data['schedule_type'];

        if ($type === 'working_day') {
            if (empty($data['scheduled_start_at']) || empty($data['scheduled_end_at'])) {
                throw ValidationException::withMessages([
                    'scheduled_start_at' => 'Working days require start and end times.',
                ]);
            }

            $start = \Illuminate\Support\Carbon::parse(
                $data['scheduled_start_at']
            );

            $end = \Illuminate\Support\Carbon::parse(
                $data['scheduled_end_at']
            );

            if ($end->lte($start)) {
                throw ValidationException::withMessages([
                    'scheduled_end_at' => 'Schedule end must be after schedule start.',
                ]);
            }

            $duration = $start->diffInMinutes($end);

            if ((int) $data['break_minutes'] >= $duration) {
                throw ValidationException::withMessages([
                    'break_minutes' => 'Break must be shorter than scheduled duration.',
                ]);
            }

            $overlap = $this->scheduleQuery($employeeId)
                ->where('schedule_type', 'working_day')
                ->where('status', 'scheduled')
                ->where('scheduled_start_at', '<', $end->toDateTimeString())
                ->where('scheduled_end_at', '>', $start->toDateTimeString());

            if ($ignoreId !== null) {
                $overlap->where('id', '<>', $ignoreId);
            }

            if ($overlap->exists()) {
                throw ValidationException::withMessages([
                    'scheduled_start_at' => 'This schedule overlaps another active schedule.',
                ]);
            }
        } else {
            if (!empty($data['scheduled_start_at']) || !empty($data['scheduled_end_at'])) {
                throw ValidationException::withMessages([
                    'scheduled_start_at' => 'Non-working schedules cannot contain working times.',
                ]);
            }

            if ((int) $data['break_minutes'] !== 0) {
                throw ValidationException::withMessages([
                    'break_minutes' => 'Non-working schedules must have zero break minutes.',
                ]);
            }

            $existing = $this->scheduleQuery($employeeId)
                ->where('work_date', $data['work_date'])
                ->where('status', 'scheduled');

            if ($ignoreId !== null) {
                $existing->where('id', '<>', $ignoreId);
            }

            if ($existing->exists()) {
                throw ValidationException::withMessages([
                    'work_date' => 'An active schedule already exists for this date.',
                ]);
            }
        }
    }

    private function payload(
        int $organizationId,
        array $data
    ): array {
        $shift = $this->shift(
            $organizationId,
            $data['shift_id'] ?? null
        );

        $branch = $this->branch(
            $organizationId,
            $data['branch_id'] ?? null
        );

        if ($data['schedule_type'] !== 'working_day' && $shift !== null) {
            throw ValidationException::withMessages([
                'shift_id' => 'Non-working schedules cannot have a shift.',
            ]);
        }

        if ($data['schedule_type'] !== 'working_day' && $branch !== null) {
            throw ValidationException::withMessages([
                'branch_id' => 'Non-working schedules cannot have a branch.',
            ]);
        }

        return [
            'shift_id' => $shift?->id,
            'branch_id' => $branch?->id,
            'work_date' => $data['work_date'],
            'scheduled_start_at' => $this->utcTimestamp($data['scheduled_start_at'] ?? null),
            'scheduled_end_at' => $this->utcTimestamp($data['scheduled_end_at'] ?? null),
            'break_minutes' => (int) $data['break_minutes'],
            'schedule_type' => $data['schedule_type'],
            'notes' => $data['notes'] ?? null,
        ];
    }

    private function utcTimestamp(?string $timestamp): ?string
    {
        return $timestamp === null
            ? null
            : \Illuminate\Support\Carbon::parse($timestamp, 'UTC')->utc()->toDateTimeString();
    }

    public function index(
        string $organizationPublicId,
        string $employeePublicId,
        array $filters = []
    ): array {
        $organization = $this->organization($organizationPublicId);
        $employee = $this->employee($organization->id, $employeePublicId);

        $query = $this->scheduleQuery($employee->id);

        if (!empty($filters['from'])) {
            $query->whereDate('work_date', '>=', $filters['from']);
        }

        if (!empty($filters['to'])) {
            $query->whereDate('work_date', '<=', $filters['to']);
        }

        if (!empty($filters['schedule_type'])) {
            $query->where('schedule_type', $filters['schedule_type']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $result = $query
            ->orderBy('work_date')
            ->orderBy('scheduled_start_at')
            ->paginate(20);

        return [
            'items' => $result->items(),
            'meta' => [
                'current_page' => $result->currentPage(),
                'last_page' => $result->lastPage(),
                'per_page' => $result->perPage(),
                'total' => $result->total(),
            ],
        ];
    }

    public function show(
        string $organizationPublicId,
        string $employeePublicId,
        int $scheduleId
    ): object {
        $organization = $this->organization($organizationPublicId);
        $employee = $this->employee($organization->id, $employeePublicId);

        $schedule = $this->scheduleQuery($employee->id)
            ->where('id', $scheduleId)
            ->first();

        abort_unless($schedule, 404);

        return $schedule;
    }

    public function store(
        string $organizationPublicId,
        string $employeePublicId,
        array $data
    ): object {
        return DB::transaction(function () use (
            $organizationPublicId,
            $employeePublicId,
            $data
        ) {
            $organization = $this->organization($organizationPublicId);
            $employee = $this->employee($organization->id, $employeePublicId);

            $payload = $this->payload($organization->id, $data);

            $this->validateSchedule($employee->id, $payload);

            $id = DB::table('employee_schedules')->insertGetId([
                'employee_id' => $employee->id,
                ...$payload,
                'status' => 'scheduled',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $this->show(
                $organizationPublicId,
                $employeePublicId,
                $id
            );
        }, 3);
    }

    public function update(
        string $organizationPublicId,
        string $employeePublicId,
        int $scheduleId,
        array $data
    ): object {
        return DB::transaction(function () use (
            $organizationPublicId,
            $employeePublicId,
            $scheduleId,
            $data
        ) {
            $organization = $this->organization($organizationPublicId);
            $employee = $this->employee($organization->id, $employeePublicId);

            $schedule = $this->scheduleQuery($employee->id)
                ->where('id', $scheduleId)
                ->lockForUpdate()
                ->first();

            abort_unless($schedule, 404);

            if ($schedule->status !== 'scheduled') {
                throw ValidationException::withMessages([
                    'schedule' => 'Only scheduled records can be updated.',
                ]);
            }

            $payload = $this->payload($organization->id, $data);

            $this->validateSchedule(
                $employee->id,
                $payload,
                $scheduleId
            );

            DB::table('employee_schedules')
                ->where('id', $scheduleId)
                ->update([
                    ...$payload,
                    'updated_at' => now(),
                ]);

            return $this->show(
                $organizationPublicId,
                $employeePublicId,
                $scheduleId
            );
        }, 3);
    }

    public function cancel(
        string $organizationPublicId,
        string $employeePublicId,
        int $scheduleId
    ): object {
        return DB::transaction(function () use (
            $organizationPublicId,
            $employeePublicId,
            $scheduleId
        ) {
            $organization = $this->organization($organizationPublicId);
            $employee = $this->employee($organization->id, $employeePublicId);

            $schedule = $this->scheduleQuery($employee->id)
                ->where('id', $scheduleId)
                ->lockForUpdate()
                ->first();

            abort_unless($schedule, 404);

            if ($schedule->status !== 'scheduled') {
                throw ValidationException::withMessages([
                    'schedule' => 'Only scheduled records can be cancelled.',
                ]);
            }

            $hasAttendance = DB::table('attendance_records')
                ->where('employee_schedule_id', $scheduleId)
                ->exists();

            if ($hasAttendance) {
                throw ValidationException::withMessages([
                    'schedule' => 'Schedules with attendance records cannot be cancelled.',
                ]);
            }

            DB::table('employee_schedules')
                ->where('id', $scheduleId)
                ->update([
                    'status' => 'cancelled',
                    'updated_at' => now(),
                ]);

            return $this->show(
                $organizationPublicId,
                $employeePublicId,
                $scheduleId
            );
        }, 3);
    }
}
