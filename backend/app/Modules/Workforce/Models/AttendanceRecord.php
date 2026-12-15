<?php

namespace App\Modules\Workforce\Models;

use App\Models\User;
use App\Shared\Models\BaseModel;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceRecord extends BaseModel
{
    use HasPublicId;

    protected $table = 'attendance_records';

    protected $hidden = [
        'check_in_latitude',
        'check_in_longitude',
        'check_out_latitude',
        'check_out_longitude',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'check_in_latitude' => 'decimal:7',
            'check_in_longitude' => 'decimal:7',
            'check_out_latitude' => 'decimal:7',
            'check_out_longitude' => 'decimal:7',
            'break_minutes' => 'integer',
            'worked_minutes' => 'integer',
            'overtime_minutes' => 'integer',
            'late_minutes' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function employeeSchedule(): BelongsTo
    {
        return $this->belongsTo(
            EmployeeSchedule::class
        );
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'approved_by_user_id'
        );
    }

    public function workLogs(): HasMany
    {
        return $this->hasMany(WorkLog::class);
    }

    public function hasCheckedIn(): bool
    {
        return $this->check_in_at !== null;
    }

    public function hasCheckedOut(): bool
    {
        return $this->check_out_at !== null;
    }

    public function isOpen(): bool
    {
        return $this->hasCheckedIn()
            && !$this->hasCheckedOut();
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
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

    public function isLate(): bool
    {
        return $this->late_minutes > 0;
    }

    public function hasOvertime(): bool
    {
        return $this->overtime_minutes > 0;
    }

    public function hasValidTimes(): bool
    {
        if ($this->check_out_at === null) {
            return true;
        }

        return $this->check_in_at !== null
            && $this->check_out_at->gte(
                $this->check_in_at
            );
    }

    public function hasValidSchedule(): bool
    {
        if ($this->employee_schedule_id === null) {
            return true;
        }

        $schedule = $this->employeeSchedule;

        return $schedule !== null
            && $this->employee_id !== null
            && (string) $schedule->employee_id
                === (string) $this->employee_id
            && $this->work_date !== null
            && $schedule->work_date !== null
            && $schedule->work_date->isSameDay(
                $this->work_date
            );
    }

    protected function coordinatesAreValid(
        mixed $latitude,
        mixed $longitude
    ): bool {
        if (
            $latitude === null
            && $longitude === null
        ) {
            return true;
        }

        return is_numeric($latitude)
            && is_numeric($longitude)
            && $latitude >= -90
            && $latitude <= 90
            && $longitude >= -180
            && $longitude <= 180;
    }

    public function hasValidCoordinates(): bool
    {
        return $this->coordinatesAreValid(
            $this->check_in_latitude,
            $this->check_in_longitude
        ) && $this->coordinatesAreValid(
            $this->check_out_latitude,
            $this->check_out_longitude
        );
    }

    public function calculateElapsedMinutes(): int
    {
        if (
            !$this->hasCheckedIn()
            || !$this->hasCheckedOut()
            || !$this->hasValidTimes()
        ) {
            return 0;
        }

        return (int) $this->check_in_at
            ->diffInMinutes($this->check_out_at);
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
                !$this->hasCheckedOut()
                || $this->break_minutes
                    <= $this->calculateElapsedMinutes()
            );
    }

    public function hasConsistentWorkedMinutes(): bool
    {
        return $this->hasCheckedIn()
            && $this->hasCheckedOut()
            && $this->hasValidTimes()
            && $this->hasValidBreak()
            && $this->worked_minutes
                === $this->calculateWorkedMinutes();
    }
}