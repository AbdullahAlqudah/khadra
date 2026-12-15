<?php

namespace App\Modules\Workforce\Services;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Workforce\Enums\WorkLogStatus;
use App\Modules\Workforce\Models\Employee;
use App\Modules\Workforce\Models\WorkLog;
use App\Shared\Models\Audit\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminWorkLogService
{
    public function __construct(private readonly AdminTeamService $teams) {}

    public function employee(Organization $organization, string $publicId): Employee
    {
        return Employee::query()->where('public_id', $publicId)
            ->whereHas('organizationMember', fn (Builder $query) => $query
                ->where('organization_id', $organization->id))
            ->firstOrFail();
    }

    public function saveDraft(Organization $organization, Employee $employee, array $data, ?string $publicId = null): WorkLog
    {
        return DB::transaction(function () use ($organization, $employee, $data, $publicId) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if (!$employee->isOperational()) {
                throw ValidationException::withMessages(['employee' => 'The employee is not operational.']);
            }

            $record = $publicId === null
                ? new WorkLog()
                : $employee->workLogs()->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
            if ($record->exists && !$record->isDraft()) {
                throw ValidationException::withMessages(['status' => 'Only draft work logs can be edited.']);
            }

            $team = empty($data['team_public_id']) ? null : $this->teams->teams($organization)
                ->where('public_id', $data['team_public_id'])->firstOrFail();
            $attendance = empty($data['attendance_public_id']) ? null : $employee->attendanceRecords()
                ->where('public_id', $data['attendance_public_id'])->firstOrFail();

            $record->forceFill([
                'employee_id' => $employee->id,
                'team_id' => array_key_exists('team_public_id', $data) ? $team?->id : $record->team_id,
                'attendance_record_id' => array_key_exists('attendance_public_id', $data)
                    ? $attendance?->id : $record->attendance_record_id,
                'work_type' => $data['work_type'],
                'started_at' => Carbon::parse($data['started_at'], 'UTC')->utc(),
                'ended_at' => empty($data['ended_at']) ? null : Carbon::parse($data['ended_at'], 'UTC')->utc(),
                'break_minutes' => $data['break_minutes'],
                'description' => $data['description'] ?? null,
                'status' => WorkLogStatus::Draft->value,
            ]);

            if (!$record->hasValidTimes() || !$record->hasValidBreak()) {
                throw ValidationException::withMessages(['break_minutes' => 'Break cannot exceed the elapsed work time.']);
            }

            $record->worked_minutes = $record->calculateWorkedMinutes();
            $record->save();

            return $record;
        }, 3);
    }

    public function transition(
        Organization $organization,
        Employee $employee,
        string $publicId,
        WorkLogStatus $target,
        int $actorId,
        ?string $reason = null
    ): WorkLog {
        return DB::transaction(function () use ($organization, $employee, $publicId, $target, $actorId, $reason) {
            $record = $employee->workLogs()->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
            $valid = match ($target) {
                WorkLogStatus::Pending => $record->isDraft() && $record->hasConsistentWorkedMinutes(),
                WorkLogStatus::Approved => $record->isSubmitted() && $record->hasConsistentWorkedMinutes(),
                WorkLogStatus::Rejected => $record->isSubmitted() && filled($reason),
                default => false,
            };

            if (!$valid) {
                throw ValidationException::withMessages(['status' => 'This work log cannot make the requested transition.']);
            }

            $previous = $record->status;
            $record->status = $target->value;
            if ($target === WorkLogStatus::Approved) {
                $record->approved_by_user_id = $actorId;
                $record->approved_at = now();
            }
            $record->save();

            (new AuditLog())->forceFill([
                'actor_user_id' => $actorId,
                'organization_id' => $organization->id,
                'module' => 'workforce',
                'action' => $target === WorkLogStatus::Pending ? 'submitted' : $target->value,
                'subject_type' => WorkLog::class,
                'subject_id' => $record->id,
                'old_values' => ['status' => $previous],
                'new_values' => ['status' => $target->value],
                'metadata' => $reason === null ? null : ['reason' => $reason],
                'created_at' => now(),
            ])->save();

            return $record;
        }, 3);
    }
}
