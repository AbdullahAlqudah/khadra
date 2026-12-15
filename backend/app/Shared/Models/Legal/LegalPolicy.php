<?php

namespace App\Shared\Models\Legal;

use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LegalPolicy extends BaseModel
{
    protected $table = 'legal_policies';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'policy_type',
    ];

    protected function casts(): array
    {
        return [
            'requires_acceptance' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(
            LegalPolicyVersion::class
        );
    }

    public function publishedVersions(): HasMany
    {
        return $this->versions()
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function effectiveVersions(): HasMany
    {
        return $this->versions()
            ->effective();
    }

    public function currentVersion(): HasOne
    {
        return $this->hasOne(
            LegalPolicyVersion::class
        )->ofMany(
            [
                'effective_from' => 'max',
                'id' => 'max',
            ],
            function ($query) {
                $query->effective();
            }
        );
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function requiresAcceptance(): bool
    {
        return (bool) $this->requires_acceptance;
    }

    public function hasEffectiveVersion(): bool
    {
        return $this->effectiveVersions()->exists();
    }

    public function isOperational(): bool
    {
        return $this->isActive()
            && $this->hasEffectiveVersion();
    }
}
