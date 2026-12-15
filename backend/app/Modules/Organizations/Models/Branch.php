<?php

namespace App\Modules\Organizations\Models;

use App\Modules\Partners\Models\Partner;
use App\Modules\Workforce\Models\EmployeeAssignment;
use App\Modules\Workforce\Models\EmployeeSchedule;
use App\Modules\Workforce\Models\Team;
use App\Shared\Models\Addresses\Address;
use App\Shared\Models\BaseModel;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends BaseModel
{
    use HasPublicId;
    use SoftDeletes;

    protected $table = 'branches';

    protected $fillable = [
        'name_ar',
        'name_en',
        'phone',
        'email',
    ];

    protected function casts(): array
    {
        return [
            'is_headquarters' => 'boolean',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(
            Organization::class
        );
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function employeeAssignments(): HasMany
    {
        return $this->hasMany(
            EmployeeAssignment::class
        );
    }

    public function activeEmployeeAssignments(): HasMany
    {
        return $this->employeeAssignments()
            ->where('status', 'active')
            ->whereDate('starts_at', '<=', today())
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhereDate('ends_at', '>=', today());
            });
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    public function activeTeams(): HasMany
    {
        return $this->teams()
            ->where('status', 'active');
    }

    public function employeeSchedules(): HasMany
    {
        return $this->hasMany(
            EmployeeSchedule::class
        );
    }

    public function upcomingEmployeeSchedules(): HasMany
    {
        return $this->employeeSchedules()
            ->where('status', 'scheduled')
            ->whereDate('work_date', '>=', today())
            ->orderBy('work_date')
            ->orderBy('scheduled_start_at');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isHeadquarters(): bool
    {
        return (bool) $this->is_headquarters;
    }

    public function isOrganizationOwned(): bool
    {
        return $this->organization_id !== null
            && $this->partner_id === null;
    }

    public function isPartnerOwned(): bool
    {
        return $this->partner_id !== null
            && $this->organization_id === null;
    }

    public function hasValidOwnership(): bool
    {
        return $this->isOrganizationOwned()
            || $this->isPartnerOwned();
    }

    public function isOperational(): bool
    {
        return $this->isActive()
            && !$this->trashed()
            && $this->hasValidOwnership()
            && (
                $this->opened_at === null
                || $this->opened_at->lte(now())
            )
            && (
                $this->closed_at === null
                || $this->closed_at->gt(now())
            );
    }
}