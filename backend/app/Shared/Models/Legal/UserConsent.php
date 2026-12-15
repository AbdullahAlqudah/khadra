<?php

namespace App\Shared\Models\Legal;

use App\Models\User;
use App\Shared\Models\BaseModel;
use App\Shared\Models\Reference\Language;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserConsent extends BaseModel
{
    use HasPublicId;

    protected $table = 'user_consents';

    public $timestamps = false;

    protected $hidden = [
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function legalPolicyVersion(): BelongsTo
    {
        return $this->belongsTo(
            LegalPolicyVersion::class
        );
    }

    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class);
    }

    public function scopeForPurpose(
        Builder $query,
        string $purpose
    ): Builder {
        return $query->where('purpose', $purpose);
    }

    public function scopeAccepted(
        Builder $query
    ): Builder {
        return $query->where('decision', 'accepted');
    }

    public function scopeDeclined(
        Builder $query
    ): Builder {
        return $query->where('decision', 'declined');
    }

    public function scopeWithdrawn(
        Builder $query
    ): Builder {
        return $query->where('decision', 'withdrawn');
    }

    public function isAccepted(): bool
    {
        return $this->decision === 'accepted';
    }

    public function isDeclined(): bool
    {
        return $this->decision === 'declined';
    }

    public function isWithdrawn(): bool
    {
        return $this->decision === 'withdrawn';
    }

    public function hasValidDecision(): bool
    {
        return in_array(
            $this->decision,
            [
                'accepted',
                'declined',
                'withdrawn',
            ],
            true
        );
    }

    public function hasMatchingTranslation(): bool
    {
        if ($this->language_id === null) {
            return false;
        }

        return $this->legalPolicyVersion
            ?->translations()
            ->where('language_id', $this->language_id)
            ->exists() ?? false;
    }

    public function hasValidRecord(): bool
    {
        return $this->user_id !== null
            && $this->legal_policy_version_id !== null
            && $this->hasValidDecision()
            && is_string($this->purpose)
            && trim($this->purpose) !== ''
            && $this->recorded_at !== null
            && $this->recorded_at->lte(now());
    }
}