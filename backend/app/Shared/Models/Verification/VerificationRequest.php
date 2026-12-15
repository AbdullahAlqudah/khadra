<?php

namespace App\Shared\Models\Verification;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerActivity;
use App\Shared\Models\BaseModel;
use App\Shared\Models\Professional\ProfessionalQualification;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VerificationRequest extends BaseModel
{
    use HasPublicId;

    protected $table = 'verification_requests';

    protected $fillable = [
        'applicant_notes',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'resolved_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function verificationType(): BelongsTo
    {
        return $this->belongsTo(VerificationType::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function partnerActivity(): BelongsTo
    {
        return $this->belongsTo(PartnerActivity::class);
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'submitted_by_user_id'
        );
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'assigned_to_user_id'
        );
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VerificationDocument::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(VerificationReview::class);
    }

    public function professionalQualifications(): HasMany
    {
        return $this->hasMany(
            ProfessionalQualification::class
        );
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isSubmitted(): bool
    {
        return $this->status === 'submitted';
    }

    public function isUnderReview(): bool
    {
        return $this->status === 'under_review';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->lessThanOrEqualTo(now());
    }

    public function hasValidTarget(): bool
    {
        $targets = [
            $this->user_id,
            $this->organization_id,
            $this->partner_id,
            $this->partner_activity_id,
        ];

        return count(
            array_filter(
                $targets,
                fn($value) => $value !== null
            )
        ) === 1;
    }

    public function getTargetTypeAttribute(): ?string
    {
        if (!$this->hasValidTarget()) {
            return null;
        }

        return match (true) {
            $this->user_id !== null => 'user',
            $this->organization_id !== null => 'organization',
            $this->partner_id !== null => 'partner',
            $this->partner_activity_id !== null => 'partner_activity',
            default => null,
        };
    }

    public function getTargetAttribute(): ?Model
    {
        return match ($this->target_type) {
            'user' => $this->user,
            'organization' => $this->organization,
            'partner' => $this->partner,
            'partner_activity' => $this->partnerActivity,
            default => null,
        };
    }

    public function hasMatchingVerificationType(): bool
    {
        $type = $this->verificationType;

        return $this->hasValidTarget()
            && $type !== null
            && $type->supportsTarget($this->target_type);
    }

    public function isVerificationValid(): bool
    {
        $type = $this->verificationType;

        return $this->isApproved()
            && $this->resolved_at !== null
            && $this->hasMatchingVerificationType()
            && $this->target !== null
            && !$this->isExpired()
            && (
                !$type->requiresExpiryDate()
                || $this->expires_at !== null
            );
    }
}
