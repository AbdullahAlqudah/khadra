<?php

namespace App\Modules\Workforce\Models;

use App\Modules\Organizations\Models\Branch;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeSchedule extends BaseModel
{
    protected $table = 'employee_schedules';

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'scheduled_start_at' => 'datetime',
            'scheduled_end_at' => 'datetime',
            'break_minutes' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(
            AttendanceRecord::class
        );
    }

    public function isWorkingDay(): bool
    {
        return $this->schedule_type === 'working_day';
    }

    public function isDayOff(): bool
    {
        return $this->schedule_type === 'day_off';
    }

    public function isHoliday(): bool
    {
        return $this->schedule_type === 'holiday';
    }

    public function isLeave(): bool
    {
        return $this->schedule_type === 'leave';
    }

    public function isScheduled(): bool
    {
        return $this->status === 'scheduled';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function hasValidTimes(): bool
    {
        if (!$this->isWorkingDay()) {
            return $this->scheduled_start_at === null
                && $this->scheduled_end_at === null;
        }

        return $this->scheduled_start_at !== null
            && $this->scheduled_end_at !== null
            && $this->scheduled_end_at->gt(
                $this->scheduled_start_at
            );
    }

    public function hasValidOrganization(): bool
    {
        $organizationId = $this->employee
            ?->organizationMember
            ?->organization_id;

        if ($organizationId === null) {
            return false;
        }

        if ($this->shift_id !== null) {
            if (
                $this->shift === null
                || (string) $this->shift->organization_id
                    !== (string) $organizationId
            ) {
                return false;
            }
        }

        if ($this->branch_id !== null) {
            if (
                $this->branch === null
                || $this->branch->partner_id !== null
                || (string) $this->branch->organization_id
                    !== (string) $organizationId
            ) {
                return false;
            }
        }

        return true;
    }

    public function getScheduledMinutesAttribute(): int
    {
        if (
            !$this->isWorkingDay()
            || !$this->hasValidTimes()
        ) {
            return 0;
        }

        return (int) $this->scheduled_start_at
            ->diffInMinutes(
                $this->scheduled_end_at
            );
    }

    public function getWorkingMinutesAttribute(): int
    {
        return max(
            0,
            $this->scheduled_minutes
                - (int) $this->break_minutes
        );
    }

    public function hasValidBreak(): bool
    {
        if (!$this->isWorkingDay()) {
            return (int) $this->break_minutes === 0;
        }

        return $this->break_minutes !== null
            && $this->break_minutes >= 0
            && $this->break_minutes
                < $this->scheduled_minutes;
    }

    public function isValidSchedule(): bool
    {
        return $this->work_date !== null
            && $this->hasValidTimes()
            && $this->hasValidOrganization()
            && $this->hasValidBreak();
    }

    public function canAcceptAttendance(): bool
    {
        return $this->isWorkingDay()
            && $this->isScheduled()
            && $this->isValidSchedule()
            && ($this->employee?->isOperational() ?? false);
    }
}