<?php

namespace App\Modules\Workforce\Services;

use App\Modules\Workforce\Enums\AttendanceStatus;
use App\Modules\Workforce\Models\AttendanceRecord;
use App\Shared\Models\Audit\AuditLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminAttendanceService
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

    private function attendanceQuery(int $employeeId)
    {
        return DB::table('attendance_records')
            ->where('employee_id', $employeeId);
    }

    public function index(
        string $organizationPublicId,
        string $employeePublicId,
        array $filters = []
    ): array {
        $organization = $this->organization($organizationPublicId);
        $employee = $this->employee($organization->id, $employeePublicId);

        $query = $this->attendanceQuery($employee->id);

        if (!empty($filters['from'])) {
            $query->whereDate('work_date', '>=', $filters['from']);
        }

        if (!empty($filters['to'])) {
            $query->whereDate('work_date', '<=', $filters['to']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['source'])) {
            $query->where('source', $filters['source']);
        }

        $result = $query
            ->orderByDesc('work_date')
            ->orderByDesc('id')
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
        int $attendanceId
    ): object {
        $organization = $this->organization($organizationPublicId);
        $employee = $this->employee($organization->id, $employeePublicId);

        $attendance = $this->attendanceQuery($employee->id)
            ->where('id', $attendanceId)
            ->first();

        abort_unless($attendance, 404);

        return $attendance;
    }

    public function checkIn(
        string $organizationPublicId,
        string $employeePublicId,
        array $data,
        ?int $actorId = null
    ): object {
        return DB::transaction(function () use (
            $organizationPublicId,
            $employeePublicId,
            $data,
            $actorId
        ) {
            $organization = $this->organization($organizationPublicId);

            $employee = DB::table('employees as e')
                ->join('organization_members as m', 'm.id', '=', 'e.organization_member_id')
                ->where('e.public_id', $employeePublicId)
                ->where('m.organization_id', $organization->id)
                ->where('m.status', 'active')
                ->whereNotNull('m.joined_at')
                ->whereNull('m.left_at')
                ->where('e.status', 'active')
                ->select('e.*')
                ->lockForUpdate()
                ->first();

            abort_unless($employee, 404);

            $workDate = $data['work_date'];

            $schedule = DB::table('employee_schedules')
                ->where('employee_id', $employee->id)
                ->whereDate('work_date', $workDate)
                ->where('schedule_type', 'working_day')
                ->where('status', 'scheduled')
                ->orderBy('scheduled_start_at')
                ->orderBy('id')
                ->first();

            if (!$schedule) {
                throw ValidationException::withMessages([
                    'work_date' => 'No active working schedule exists for this date.',
                ]);
            }

            $existing = $this->attendanceQuery($employee->id)
                ->whereDate('work_date', $workDate)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                throw ValidationException::withMessages([
                    'attendance' => 'Attendance has already been recorded for this date.',
                ]);
            }

            $checkInAt = now()->utc();
            $shift = $schedule->shift_id ? DB::table('shifts')->find($schedule->shift_id) : null;
            $timezone = $shift->timezone ?? config('app.workforce_timezone');
            $localDate = $checkInAt->copy()->setTimezone($timezone)->toDateString();
            $scheduledStart = $schedule->scheduled_start_at
                ? Carbon::parse($schedule->scheduled_start_at, 'UTC')
                : null;
            $scheduledEnd = $schedule->scheduled_end_at
                ? Carbon::parse($schedule->scheduled_end_at, 'UTC')
                : null;
            $overnight = $scheduledStart && $scheduledEnd
                && $workDate === $scheduledStart->copy()->setTimezone($timezone)->toDateString()
                && $localDate === $scheduledEnd->copy()->setTimezone($timezone)->toDateString()
                && $checkInAt->between($scheduledStart, $scheduledEnd);

            if ($workDate !== $localDate && !$overnight) {
                throw ValidationException::withMessages([
                    'work_date' => 'Check-in must use the current local work date or an ongoing overnight schedule.',
                ]);
            }

            $lateMinutes = 0;

            if ($scheduledStart !== null) {
                $gracePeriod = (int) ($shift->grace_period_minutes ?? 0);

                $allowedStartTimestamp = $scheduledStart->timestamp
                    + ($gracePeriod * 60);

                $lateSeconds = $checkInAt->timestamp
                    - $allowedStartTimestamp;

                $lateMinutes = max(
                    0,
                    (int) floor($lateSeconds / 60)
                );
            }

            $id = DB::table('attendance_records')->insertGetId([
                'public_id' => (string) Str::ulid(),
                'employee_id' => $employee->id,
                'employee_schedule_id' => $schedule->id,
                'work_date' => $workDate,
                'check_in_at' => $checkInAt,
                'check_in_latitude' => $data['latitude'] ?? null,
                'check_in_longitude' => $data['longitude'] ?? null,
                'check_out_at' => null,
                'break_minutes' => 0,
                'worked_minutes' => 0,
                'overtime_minutes' => 0,
                'late_minutes' => $lateMinutes,
                'status' => AttendanceStatus::Pending->value,
                'source' => $data['source'] ?? 'manual',
                'notes' => $data['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->audit($organization->id, $id, $actorId, 'checked_in');

            return $this->show(
                $organizationPublicId,
                $employeePublicId,
                $id
            );
        }, 3);
    }

    public function checkOut(
        string $organizationPublicId,
        string $employeePublicId,
        int $attendanceId,
        array $data,
        ?int $actorId = null
    ): object {
        return DB::transaction(function () use (
            $organizationPublicId,
            $employeePublicId,
            $attendanceId,
            $data,
            $actorId
        ) {
            $organization = $this->organization($organizationPublicId);
            $employee = $this->employee($organization->id, $employeePublicId);

            $attendance = $this->attendanceQuery($employee->id)
                ->where('id', $attendanceId)
                ->lockForUpdate()
                ->first();

            abort_unless($attendance, 404);

            if ($attendance->check_in_at === null || $attendance->check_out_at !== null) {
                throw ValidationException::withMessages([
                    'attendance' => 'Attendance is not open for check-out.',
                ]);
            }

            if ($attendance->status !== AttendanceStatus::Pending->value) {
                throw ValidationException::withMessages([
                    'attendance' => 'Only pending attendance can be checked out.',
                ]);
            }

            $checkOutAt = now()->utc();

            $checkInAt = \Illuminate\Support\Carbon::parse(
                $attendance->check_in_at,
                $checkOutAt->timezone
            );

            if ($checkOutAt->lte($checkInAt)) {
                throw ValidationException::withMessages([
                    'check_out' => 'Check-out must be after check-in.',
                ]);
            }

            $elapsedSeconds = $checkOutAt->timestamp
                - $checkInAt->timestamp;

            $elapsedMinutes = (int) floor($elapsedSeconds / 60);

            $breakMinutes = (int) ($data['break_minutes'] ?? 0);

            if ($breakMinutes > $elapsedMinutes) {
                throw ValidationException::withMessages([
                    'break_minutes' => 'Break cannot exceed elapsed attendance time.',
                ]);
            }

            $workedMinutes = max(0, $elapsedMinutes - $breakMinutes);

            $schedule = DB::table('employee_schedules')
                ->where('id', $attendance->employee_schedule_id)
                ->first();

            $overtimeMinutes = 0;

            if ($schedule?->scheduled_end_at !== null) {
                $scheduledEnd = \Illuminate\Support\Carbon::parse(
                    $schedule->scheduled_end_at,
                    $checkOutAt->timezone
                );

                $overtimeSeconds = $checkOutAt->timestamp
                    - $scheduledEnd->timestamp;

                $overtimeMinutes = max(
                    0,
                    (int) floor($overtimeSeconds / 60)
                );
            }

            DB::table('attendance_records')
                ->where('id', $attendanceId)
                ->update([
                    'check_out_at' => $checkOutAt,
                    'check_out_latitude' => $data['latitude'] ?? null,
                    'check_out_longitude' => $data['longitude'] ?? null,
                    'break_minutes' => $breakMinutes,
                    'worked_minutes' => $workedMinutes,
                    'overtime_minutes' => $overtimeMinutes,
                    'updated_at' => now(),
                ]);

            $this->audit($organization->id, $attendanceId, $actorId, 'checked_out');

            return $this->show(
                $organizationPublicId,
                $employeePublicId,
                $attendanceId
            );
        }, 3);
    }

    public function approve(
        string $organizationPublicId,
        string $employeePublicId,
        int $attendanceId,
        int $approvedByUserId
    ): object {
        return DB::transaction(function () use (
            $organizationPublicId,
            $employeePublicId,
            $attendanceId,
            $approvedByUserId
        ) {
            $organization = $this->organization($organizationPublicId);
            $employee = $this->employee(
                $organization->id,
                $employeePublicId
            );

            $attendance = $this->attendanceQuery($employee->id)
                ->where('id', $attendanceId)
                ->lockForUpdate()
                ->first();

            abort_unless($attendance, 404);

            if ($attendance->status !== AttendanceStatus::Pending->value) {
                throw ValidationException::withMessages([
                    'attendance' => 'Only pending attendance can be approved.',
                ]);
            }

            if (
                $attendance->check_in_at === null
                || $attendance->check_out_at === null
            ) {
                throw ValidationException::withMessages([
                    'attendance' => 'Attendance must have both check-in and check-out before approval.',
                ]);
            }

            DB::table('attendance_records')
                ->where('id', $attendanceId)
                ->update([
                    'status' => AttendanceStatus::Approved->value,
                    'approved_by_user_id' => $approvedByUserId,
                    'approved_at' => now(),
                    'updated_at' => now(),
                ]);

            $this->audit($organization->id, $attendanceId, $approvedByUserId, 'approved');

            return $this->show(
                $organizationPublicId,
                $employeePublicId,
                $attendanceId
            );
        }, 3);
    }

    public function reject(
        string $organizationPublicId,
        string $employeePublicId,
        int $attendanceId,
        ?int $actorId = null,
        ?string $reason = null
    ): object {
        return DB::transaction(function () use (
            $organizationPublicId,
            $employeePublicId,
            $attendanceId,
            $actorId,
            $reason
        ) {
            $organization = $this->organization($organizationPublicId);
            $employee = $this->employee(
                $organization->id,
                $employeePublicId
            );

            $attendance = $this->attendanceQuery($employee->id)
                ->where('id', $attendanceId)
                ->lockForUpdate()
                ->first();

            abort_unless($attendance, 404);

            if ($attendance->status !== AttendanceStatus::Pending->value) {
                throw ValidationException::withMessages([
                    'attendance' => 'Only pending attendance can be rejected.',
                ]);
            }

            DB::table('attendance_records')
                ->where('id', $attendanceId)
                ->update([
                    'status' => AttendanceStatus::Rejected->value,
                    'updated_at' => now(),
                ]);

            $this->audit(
                $organization->id,
                $attendanceId,
                $actorId,
                'rejected',
                $reason === null ? null : ['reason' => $reason]
            );

            return $this->show(
                $organizationPublicId,
                $employeePublicId,
                $attendanceId
            );
        }, 3);
    }

    private function audit(
        int $organizationId,
        int $attendanceId,
        ?int $actorId,
        string $action,
        ?array $metadata = null
    ): void {
        (new AuditLog())->forceFill([
            'actor_user_id' => $actorId,
            'organization_id' => $organizationId,
            'module' => 'workforce',
            'action' => $action,
            'subject_type' => AttendanceRecord::class,
            'subject_id' => $attendanceId,
            'metadata' => $metadata,
            'created_at' => now(),
        ])->save();
    }
}
