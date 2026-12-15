<?php

namespace App\Modules\Workforce\Models;

use App\Modules\Organizations\Models\Branch;
use App\Shared\Models\BaseModel;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Team extends BaseModel
{
    use HasPublicId;

    protected $table = 'teams';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'team_type',
        'description',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    public function activeMembers(): HasMany
    {
        return $this->members()
            ->where('status', 'active')
            ->whereDate('joined_at', '<=', today())
            ->where(function ($query) {
                $query->whereNull('left_at')
                    ->orWhereDate('left_at', '>', today());
            });
    }

    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(
            Employee::class,
            'team_members',
            'team_id',
            'employee_id'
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

    public function leaders(): HasMany
    {
        return $this->activeMembers()
            ->where('team_role', 'leader');
    }

    public function supervisors(): HasMany
    {
        return $this->activeMembers()
            ->where('team_role', 'supervisor');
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

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isFieldTeam(): bool
    {
        return $this->team_type === 'field';
    }

    public function isOperationalTeam(): bool
    {
        return $this->team_type === 'operational';
    }

    public function hasValidBranch(): bool
    {
        if ($this->branch_id === null) {
            return true;
        }

        $branch = $this->branch;
        $organizationId = $this->department
            ?->organization_id;

        return $branch !== null
            && $organizationId !== null
            && $branch->partner_id === null
            && (string) $branch->organization_id
                === (string) $organizationId;
    }

    public function isOperational(): bool
    {
        return $this->isActive()
            && ($this->department?->isActive() ?? false)
            && (
                $this->department?->organization?->isActive()
                ?? false
            )
            && $this->hasValidBranch()
            && (
                $this->branch_id === null
                || ($this->branch?->isOperational() ?? false)
            );
    }
}