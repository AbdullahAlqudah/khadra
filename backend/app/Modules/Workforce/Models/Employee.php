<?php

namespace App\Modules\Workforce\Models;

use App\Modules\Organizations\Models\OrganizationMember;
use App\Shared\Models\BaseModel;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends BaseModel
{
    use HasPublicId;

    protected $table = 'employees';

    protected $hidden = [
        'termination_reason',
    ];

    protected function casts(): array
    {
        return [
            'hire_date' => 'date',
            'probation_end_date' => 'date',
            'termination_date' => 'date',
        ];
    }

    public function organizationMember(): BelongsTo
    {
        return $this->belongsTo(
            OrganizationMember::class
        );
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(
            EmployeeAssignment::class
        );
    }

    public function activeAssignments(): HasMany
    {
        return $this->assignments()
            ->where('status', 'active')
            ->whereDate('starts_at', '<=', today())
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhereDate('ends_at', '>=', today());
            });
    }

    public function primaryAssignment(): HasOne
    {
        return $this->hasOne(
            EmployeeAssignment::class
        )
            ->where('is_primary', true)
            ->where('status', 'active')
            ->whereDate('starts_at', '<=', today())
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhereDate('ends_at', '>=', today());
            })
            ->orderByDesc('starts_at')
            ->orderByDesc('id');
    }

    public function managedAssignments(): HasMany
    {
        return $this->hasMany(
            EmployeeAssignment::class,
            'manager_employee_id'
        );
    }

    public function compensations(): HasMany
    {
        return $this->hasMany(
            EmployeeCompensation::class
        );
    }

    public function effectiveCompensations(): HasMany
    {
        return $this->compensations()
            ->whereNotNull('approved_by_user_id')
            ->where(function ($query) {
                $query->whereNull('effective_from')
                    ->orWhereDate(
                        'effective_from',
                        '<=',
                        today()
                    );
            })
            ->where(function ($query) {
                $query->whereNull('effective_until')
                    ->orWhereDate(
                        'effective_until',
                        '>=',
                        today()
                    );
            });
    }

    public function documents(): HasMany
    {
        return $this->hasMany(
            EmployeeDocument::class
        );
    }

    public function activeDocuments(): HasMany
    {
        return $this->documents()
            ->where('status', 'active');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(
            EmployeeStatusHistory::class
        );
    }

    public function teamMemberships(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    public function activeTeamMemberships(): HasMany
    {
        return $this->teamMemberships()
            ->where('status', 'active')
            ->whereDate('joined_at', '<=', today())
            ->where(function ($query) {
                $query->whereNull('left_at')
                    ->orWhereDate('left_at', '>', today());
            });
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(
            Team::class,
            'team_members',
            'employee_id',
            'team_id'
        )
            ->withPivot([
                'id',
                'team_role',
                'joined_at',
                'left_at',
                'status',
            ])
            ->withTimestamps();
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(
            EmployeeSchedule::class
        );
    }

    public function upcomingSchedules(): HasMany
    {
        return $this->schedules()
            ->where('status', 'scheduled')
            ->whereDate('work_date', '>=', today())
            ->orderBy('work_date')
            ->orderBy('scheduled_start_at');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(
            AttendanceRecord::class
        );
    }

    public function approvedAttendanceRecords(): HasMany
    {
        return $this->attendanceRecords()
            ->where('status', 'approved')
            ->whereNotNull('approved_at')
            ->whereNotNull('approved_by_user_id');
    }

    public function openAttendanceRecords(): HasMany
    {
        return $this->attendanceRecords()
            ->whereNotNull('check_in_at')
            ->whereNull('check_out_at')
            ->where('status', 'pending');
    }

    public function workLogs(): HasMany
    {
        return $this->hasMany(WorkLog::class);
    }

    public function approvedWorkLogs(): HasMany
    {
        return $this->workLogs()
            ->where('status', 'approved')
            ->whereNotNull('approved_at')
            ->whereNotNull('approved_by_user_id');
    }

    public function openWorkLogs(): HasMany
    {
        return $this->workLogs()
            ->where('status', 'draft')
            ->whereNotNull('started_at')
            ->whereNull('ended_at');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function isTerminated(): bool
    {
        return $this->status === 'terminated'
            || (
                $this->termination_date !== null
                && $this->termination_date->lte(today())
            );
    }

    public function hasStartedEmployment(): bool
    {
        return $this->hire_date !== null
            && $this->hire_date->lte(today());
    }

    public function isOnProbation(): bool
    {
        return $this->hasStartedEmployment()
            && !$this->isTerminated()
            && $this->probation_end_date !== null
            && $this->probation_end_date->gte(today());
    }

    public function isFullTime(): bool
    {
        return $this->employment_type === 'full_time';
    }

    public function isPartTime(): bool
    {
        return $this->employment_type === 'part_time';
    }

    public function isContractor(): bool
    {
        return $this->employment_type === 'contract';
    }

    public function hasValidEmploymentDates(): bool
    {
        if ($this->hire_date === null) {
            return false;
        }

        if (
            $this->probation_end_date !== null
            && $this->probation_end_date->lt($this->hire_date)
        ) {
            return false;
        }

        if (
            $this->termination_date !== null
            && $this->termination_date->lt($this->hire_date)
        ) {
            return false;
        }

        return true;
    }

    public function hasActiveMembership(): bool
    {
        return $this->organizationMember?->isActive()
            ?? false;
    }

    public function hasActiveUser(): bool
    {
        return $this->organizationMember?->user?->isActive()
            ?? false;
    }

    public function hasActiveOrganization(): bool
    {
        return $this->organizationMember
            ?->organization
            ?->isActive() ?? false;
    }

    public function isOperational(): bool
    {
        return $this->isActive()
            && !$this->isSuspended()
            && !$this->isTerminated()
            && $this->hasStartedEmployment()
            && $this->hasValidEmploymentDates()
            && $this->hasActiveMembership()
            && $this->hasActiveUser()
            && $this->hasActiveOrganization();
    }

    public function getDisplayNameAttribute(): ?string
    {
        return $this->organizationMember?->user?->name;
    }
}