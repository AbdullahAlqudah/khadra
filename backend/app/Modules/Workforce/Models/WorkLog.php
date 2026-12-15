<?php

namespace App\Modules\Workforce\Models;

use App\Models\User;
use App\Shared\Models\BaseModel;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class WorkLog extends BaseModel
{
    use HasPublicId;

    protected $table = 'work_logs';

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'break_minutes' => 'integer',
            'worked_minutes' => 'integer',
            'reference_id' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(
            AttendanceRecord::class
        );
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'approved_by_user_id'
        );
    }

    public function reference(): MorphTo
    {
        return $this->morphTo(
            'reference',
            'reference_type',
            'reference_id'
        );
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isSubmitted(): bool
    {
        return in_array($this->status, ['pending', 'submitted'], true);
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved'
            && $this->approved_at !== null
            && $this->approved_by_user_id !== null;
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isOpen(): bool
    {
        return $this->started_at !== null
            && $this->ended_at === null;
    }

    public function hasValidTimes(): bool
    {
        return $this->started_at !== null
            && (
                $this->ended_at === null
                || $this->ended_at->gte(
                    $this->started_at
                )
            );
    }

    public function hasValidReference(): bool
    {
        if (
            $this->reference_type === null
            && $this->reference_id === null
        ) {
            return true;
        }

        return is_string($this->reference_type)
            && trim($this->reference_type) !== ''
            && $this->reference_id !== null
            && $this->reference_id > 0;
    }

    public function hasValidAttendance(): bool
    {
        if ($this->attendance_record_id === null) {
            return true;
        }

        $attendance = $this->attendanceRecord;

        return $attendance !== null
            && $this->employee_id !== null
            && (string) $attendance->employee_id
                === (string) $this->employee_id;
    }

    public function hasValidTeam(): bool
    {
        if ($this->team_id === null) {
            return true;
        }

        $employeeOrganizationId = $this->employee
            ?->organizationMember
            ?->organization_id;

        $teamOrganizationId = $this->team
            ?->department
            ?->organization_id;

        return $employeeOrganizationId !== null
            && $teamOrganizationId !== null
            && (string) $employeeOrganizationId
                === (string) $teamOrganizationId;
    }

    public function calculateElapsedMinutes(): int
    {
        if (
            !$this->hasValidTimes()
            || $this->ended_at === null
        ) {
            return 0;
        }

        return (int) $this->started_at
            ->diffInMinutes($this->ended_at);
    }

    public function calculateWorkedMinutes(): int
    {
        return max(
            0,
            $this->calculateElapsedMinutes()
                - (int) $this->break_minutes
        );
    }

    public function hasValidBreak(): bool
    {
        return $this->break_minutes !== null
            && $this->break_minutes >= 0
            && (
                $this->ended_at === null
                || $this->break_minutes
                    <= $this->calculateElapsedMinutes()
            );
    }

    public function hasConsistentWorkedMinutes(): bool
    {
        return $this->ended_at !== null
            && $this->hasValidTimes()
            && $this->hasValidBreak()
            && $this->worked_minutes
                === $this->calculateWorkedMinutes();
    }

    public function isValidWorkLog(): bool
    {
        return $this->employee !== null
            && $this->hasValidTimes()
            && $this->hasValidReference()
            && $this->hasValidAttendance()
            && $this->hasValidTeam()
            && $this->hasValidBreak();
    }
}
