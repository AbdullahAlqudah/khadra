<?php

namespace App\Shared\Models\Legal;

use App\Models\User;
use App\Shared\Models\BaseModel;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LegalPolicyVersion extends BaseModel
{
    use HasPublicId;

    protected $table = 'legal_policy_versions';

    protected function casts(): array
    {
        return [
            'requires_reacceptance' => 'boolean',
            'published_at' => 'datetime',
            'effective_from' => 'datetime',
            'effective_until' => 'datetime',
        ];
    }

    public function legalPolicy(): BelongsTo
    {
        return $this->belongsTo(
            LegalPolicy::class
        );
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'published_by_user_id'
        );
    }

    public function translations(): HasMany
    {
        return $this->hasMany(
            LegalPolicyVersionTranslation::class
        );
    }

    public function userConsents(): HasMany
    {
        return $this->hasMany(UserConsent::class);
    }

    public function acceptedConsents(): HasMany
    {
        return $this->userConsents()
            ->where('decision', 'accepted');
    }

    public function declinedConsents(): HasMany
    {
        return $this->userConsents()
            ->where('decision', 'declined');
    }

    public function withdrawnConsents(): HasMany
    {
        return $this->userConsents()
            ->where('decision', 'withdrawn');
    }

    public function scopeEffective(
        Builder $query
    ): Builder {
        $now = now();

        return $query
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', $now)
            ->whereNotNull('effective_from')
            ->where('effective_from', '<=', $now)
            ->where(function ($query) use ($now) {
                $query->whereNull('effective_until')
                    ->orWhere('effective_until', '>', $now);
            });
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isPublished(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    public function isArchived(): bool
    {
        return $this->status === 'archived';
    }

    public function requiresReacceptance(): bool
    {
        return (bool) $this->requires_reacceptance;
    }

    public function hasStarted(): bool
    {
        return $this->effective_from !== null
            && $this->effective_from->lte(now());
    }

    public function isExpired(): bool
    {
        return $this->effective_until !== null
            && $this->effective_until->lte(now());
    }

    public function hasValidDates(): bool
    {
        return $this->effective_until === null
            || (
                $this->effective_from !== null
                && $this->effective_until->gt(
                    $this->effective_from
                )
            );
    }

    public function isEffective(): bool
    {
        return $this->isPublished()
            && $this->hasStarted()
            && !$this->isExpired()
            && $this->hasValidDates();
    }

    public function isOperational(): bool
    {
        return $this->isEffective()
            && ($this->legalPolicy?->isActive() ?? false);
    }
}