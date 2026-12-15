<?php

namespace App\Shared\Models\Professional;

use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Specialization extends BaseModel
{
    protected $table = 'specializations';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'description_ar',
        'description_en',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function qualifications(): HasMany
    {
        return $this->hasMany(
            ProfessionalQualification::class
        );
    }

    public function expertSpecializations(): HasMany
    {
        return $this->hasMany(
            ExpertSpecialization::class
        );
    }

    public function experts(): BelongsToMany
    {
        return $this->belongsToMany(
            ExpertProfile::class,
            'expert_specializations',
            'specialization_id',
            'expert_profile_id'
        )
            ->withPivot([
                'id',
                'is_primary',
            ])
            ->withTimestamps();
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }
}