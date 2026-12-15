<?php

namespace App\Modules\Partners\Models;

use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Activity extends BaseModel
{
    protected $table = 'activities';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'description_ar',
        'description_en',
        'requires_verification',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'requires_verification' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function partnerActivities(): HasMany
    {
        return $this->hasMany(
            PartnerActivity::class
        );
    }

    public function partners(): BelongsToMany
    {
        return $this->belongsToMany(
            Partner::class,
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

    public function requiresVerification(): bool
    {
        return $this->requires_verification;
    }

    public function isActive(): bool
    {
        return $this->is_active;
    }
}