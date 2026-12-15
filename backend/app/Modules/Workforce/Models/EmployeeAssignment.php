<?php

namespace App\Modules\Workforce\Models;

use App\Modules\Organizations\Models\Branch;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeAssignment extends BaseModel
{
    protected $table = 'employee_assignments';

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'is_primary' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(
            Employee::class,
            'manager_employee_id'
        );
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isPrimary(): bool
    {
        return (bool) $this->is_primary;
    }

    public function hasStarted(): bool
    {
        return $this->starts_at !== null
            && $this->starts_at->lte(today());
    }

    public function hasEnded(): bool
    {
        return $this->ends_at !== null
            && $this->ends_at->lt(today());
    }

    public function hasValidDates(): bool
    {
        return $this->starts_at !== null
            && (
                $this->ends_at === null
                || $this->ends_at->gte($this->starts_at)
            );
    }

    public function hasValidOrganization(): bool
    {
        $organizationId = $this->employee
            ?->organizationMember
            ?->organization_id;

        $positionOrganizationId = $this->position
            ?->department
            ?->organization_id;

        if (
            $organizationId === null
            || $positionOrganizationId === null
            || (string) $organizationId
                !== (string) $positionOrganizationId
        ) {
            return false;
        }

        if ($this->branch_id !== null) {
            $branch = $this->branch;

            if (
                $branch === null
                || (string) $branch->organization_id
                    !== (string) $organizationId
                || $branch->partner_id !== null
            ) {
                return false;
            }
        }

        if ($this->manager_employee_id !== null) {
            $managerOrganizationId = $this->manager
                ?->organizationMember
                ?->organization_id;

            if (
                $managerOrganizationId === null
                || (string) $managerOrganizationId
                    !== (string) $organizationId
            ) {
                return false;
            }
        }

        return true;
    }

    public function hasValidManager(): bool
    {
        if ($this->manager_employee_id === null) {
            return true;
        }

        return $this->employee_id !== null
            && $this->manager !== null
            && (string) $this->manager_employee_id
                !== (string) $this->employee_id;
    }

    public function isEffective(): bool
    {
        return $this->isActive()
            && $this->hasStarted()
            && !$this->hasEnded()
            && $this->hasValidDates()
            && $this->hasValidOrganization()
            && $this->hasValidManager();
    }

    public function isOperational(): bool
    {
        return $this->isEffective()
            && ($this->employee?->isOperational() ?? false)
            && ($this->position?->isOperational() ?? false)
            && (
                $this->branch_id === null
                || ($this->branch?->isOperational() ?? false)
            );
    }
}