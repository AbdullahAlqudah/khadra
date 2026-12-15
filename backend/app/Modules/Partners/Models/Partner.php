<?php

namespace App\Modules\Partners\Models;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\Branch;
use App\Shared\Models\BaseModel;
use App\Shared\Models\Verification\VerificationRequest;
use App\Shared\Traits\HasPublicId;
use App\Shared\Traits\HasMedia;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Partner extends BaseModel
{
    use HasPublicId;
    use HasMedia;

    protected $table = 'partners';

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function partnerActivities(): HasMany
    {
        return $this->hasMany(PartnerActivity::class);
    }

    public function activities(): BelongsToMany
    {
        return $this->belongsToMany(
            Activity::class,
            'partner_activities'
        )
            ->withPivot([
                'id',
                'public_id',
                'status',
                'verification_status',
                'approval_status',
                'approved_by_user_id',
                'approved_at',
                'suspended_at',
                'license_expires_at',
                'suspension_reason',
            ])
            ->withTimestamps();
    }

    public function activeActivities(): HasMany
    {
        return $this->partnerActivities()
            ->where('status', 'active');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(
            PartnerStatusHistory::class
        );
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(PartnerAddress::class);
    }

    public function activeAddresses(): HasMany
    {
        return $this->addresses()
            ->where('is_active', true);
    }

    public function defaultAddresses(): HasMany
    {
        return $this->activeAddresses()
            ->where('is_default', true);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function activeBranches(): HasMany
    {
        return $this->branches()
            ->where('status', 'active');
    }

    public function headquarters(): HasOne
    {
        return $this->hasOne(Branch::class)
            ->where('is_headquarters', true)
            ->where('status', 'active');
    }

    public function verificationRequests(): HasMany
    {
        return $this->hasMany(
            VerificationRequest::class
        );
    }

    public function isIndividual(): bool
    {
        return $this->partner_type === 'individual';
    }

    public function isOrganization(): bool
    {
        return $this->partner_type === 'organization';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isVerified(): bool
    {
        return $this->verification_status === 'verified';
    }

    public function hasValidOwnership(): bool
    {
        return (
            $this->isIndividual()
            && $this->user_id !== null
            && $this->organization_id === null
        ) || (
            $this->isOrganization()
            && $this->organization_id !== null
            && $this->user_id === null
        );
    }

    public function getDisplayNameAttribute(): ?string
    {
        if ($this->isIndividual()) {
            return $this->user?->name;
        }

        if ($this->isOrganization()) {
            return $this->organization?->commercial_name
                ?? $this->organization?->legal_name;
        }

        return null;
    }
}
