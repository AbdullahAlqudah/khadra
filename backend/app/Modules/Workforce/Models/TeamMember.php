<?php

namespace App\Modules\Workforce\Models;

use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamMember extends BaseModel
{
    protected $table = 'team_members';

    protected function casts(): array
    {
        return [
            'joined_at' => 'date',
            'left_at' => 'date',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function isLeader(): bool
    {
        return $this->team_role === 'leader';
    }

    public function isSupervisor(): bool
    {
        return $this->team_role === 'supervisor';
    }

    public function isMember(): bool
    {
        return $this->team_role === 'member';
    }

    public function hasJoined(): bool
    {
        return $this->joined_at !== null
            && $this->joined_at->lte(today());
    }

    public function hasLeft(): bool
    {
        return $this->left_at !== null
            && $this->left_at->lte(today());
    }

    public function hasValidDates(): bool
    {
        return $this->joined_at !== null
            && (
                $this->left_at === null
                || $this->left_at->gte($this->joined_at)
            );
    }

    public function hasValidOrganization(): bool
    {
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

    public function isActive(): bool
    {
        return $this->status === 'active'
            && $this->hasJoined()
            && !$this->hasLeft()
            && $this->hasValidDates();
    }

    public function isOperational(): bool
    {
        return $this->isActive()
            && $this->hasValidOrganization()
            && ($this->employee?->isOperational() ?? false)
            && ($this->team?->isOperational() ?? false);
    }
}