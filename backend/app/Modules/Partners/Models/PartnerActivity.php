<?php

namespace App\Modules\Partners\Models;

use App\Models\User;
use App\Modules\Partners\Models\Profiles\SupplierProfile;
use App\Modules\Partners\Models\Profiles\NurseryProfile;
use App\Modules\Partners\Models\Profiles\ServiceProviderProfile;
use App\Shared\Models\BaseModel;
use App\Shared\Models\Verification\VerificationRequest;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PartnerActivity extends BaseModel
{
    use HasPublicId;

    protected $table = 'partner_activities';

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'suspended_at' => 'datetime',
            'license_expires_at' => 'datetime',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(
            Partner::class
        );
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(
            Activity::class
        );
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'approved_by_user_id'
        );
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(
            PartnerActivityStatusHistory::class
        );
    }

    public function verificationRequests(): HasMany
    {
        return $this->hasMany(
            VerificationRequest::class
        );
    }

    public function supplierProfile(): HasOne
    {
        return $this->hasOne(
            SupplierProfile::class
        );
    }

    public function nurseryProfile(): HasOne
    {
        return $this->hasOne(
            NurseryProfile::class
        );
    }

    public function serviceProviderProfile(): HasOne
    {
        return $this->hasOne(
            ServiceProviderProfile::class
        );
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isVerified(): bool
    {
        return $this->verification_status === 'verified';
    }

    public function isApproved(): bool
    {
        return $this->approval_status === 'approved';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended'
            || $this->suspended_at !== null;
    }

    public function isLicenseExpired(): bool
    {
        return $this->license_expires_at !== null
            && $this->license_expires_at
            ->lessThanOrEqualTo(now());
    }

    public function isActivity(string $code): bool
    {
        return $this->activity?->code === $code;
    }

    public function isSupplier(): bool
    {
        return $this->isActivity('supplier');
    }

    public function isNursery(): bool
    {
        return $this->isActivity('nursery');
    }

    public function isServiceProvider(): bool
    {
        return $this->isActivity('service_provider');
    }

    public function isMarketplaceSeller(): bool
    {
        return $this->isActivity('marketplace_seller');
    }

    public function isAgriculturalExpert(): bool
    {
        return $this->isActivity('agricultural_expert');
    }

    public function hasRequiredProfile(): bool
    {
        return match ($this->activity?->code) {
            'supplier' =>
            $this->supplierProfile !== null,

            'nursery' =>
            $this->nurseryProfile !== null,

            'service_provider' =>
            $this->serviceProviderProfile !== null,

            null => false,

            default => true,
        };
    }

    public function canOperate(): bool
    {
        $partner = $this->partner;
        $activity = $this->activity;

        if ($partner === null || $activity === null) {
            return false;
        }

        if (
            !$partner->isActive()
            || !$partner->isVerified()
            || !$partner->hasValidOwnership()
            || !$activity->isActive()
        ) {
            return false;
        }

        if (
            !$this->isActive()
            || !$this->isApproved()
            || $this->isSuspended()
            || $this->isLicenseExpired()
            || !$this->hasRequiredProfile()
        ) {
            return false;
        }

        if (
            $activity->requiresVerification()
            && !$this->isVerified()
        ) {
            return false;
        }

        return true;
    }
}
