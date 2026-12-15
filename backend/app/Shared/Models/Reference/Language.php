<?php

namespace App\Shared\Models\Reference;

use App\Modules\Identity\Models\UserPreference;
use App\Shared\Models\BaseModel;
use App\Shared\Models\Legal\LegalPolicyVersionTranslation;
use App\Shared\Models\Legal\UserConsent;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Language extends BaseModel
{
    protected $table = 'languages';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'native_name',
        'direction',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function userPreferences(): HasMany
    {
        return $this->hasMany(
            UserPreference::class
        );
    }

    public function legalPolicyTranslations(): HasMany
    {
        return $this->hasMany(
            LegalPolicyVersionTranslation::class
        );
    }

    public function userConsents(): HasMany
    {
        return $this->hasMany(
            UserConsent::class
        );
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function isRtl(): bool
    {
        return $this->direction === 'rtl';
    }

    public function isLtr(): bool
    {
        return $this->direction === 'ltr';
    }
}