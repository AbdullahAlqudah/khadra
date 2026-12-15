<?php

namespace App\Modules\Organizations\Models;

use App\Models\User;
use App\Modules\Workforce\Models\Employee;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrganizationMember extends BaseModel
{
    protected $table = 'organization_members';

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(
            Organization::class
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'invited_by_user_id'
        );
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active'
            && $this->joined_at !== null
            && $this->left_at === null;
    }

    public function isInvited(): bool
    {
        return $this->status === 'invited';
    }

    public function hasLeft(): bool
    {
        return $this->left_at !== null;
    }

    public function hasEmployeeProfile(): bool
    {
        return $this->employee !== null;
    }

    public function isActiveEmployee(): bool
    {
        return $this->isActive()
            && ($this->employee?->isOperational() ?? false);
    }
}