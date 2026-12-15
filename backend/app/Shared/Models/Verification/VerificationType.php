<?php

namespace App\Shared\Models\Verification;

use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VerificationType extends BaseModel
{
    protected $table = 'verification_types';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'description_ar',
        'description_en',
        'target_type',
        'requires_expiry_date',
        'requires_manual_review',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'requires_expiry_date' => 'boolean',
            'requires_manual_review' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function requests(): HasMany
    {
        return $this->hasMany(
            VerificationRequest::class
        );
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function requiresExpiryDate(): bool
    {
        return (bool) $this->requires_expiry_date;
    }

    public function requiresManualReview(): bool
    {
        return (bool) $this->requires_manual_review;
    }

    public function supportsTarget(
        string $targetType
    ): bool {
        return $this->target_type === $targetType;
    }
}