<?php

namespace App\Modules\Agriculture\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PlantSpecies extends Model
{
    protected $table = 'plant_species';

    protected $fillable = [
        'plant_family_id',
        'scientific_name',
        'slug',
        'name_ar',
        'name_en',
        'plant_type',
        'life_cycle',
        'description_ar',
        'description_en',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Model $model): void {
            if (!$model->public_id) {
                $model->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }


    public function family(): BelongsTo
    {
        return $this->belongsTo(PlantFamily::class, 'plant_family_id');
    }

    public function varieties(): HasMany
    {
        return $this->hasMany(PlantVariety::class, 'plant_species_id');
    }

    public function growingProfiles(): HasMany
    {
        return $this->hasMany(PlantGrowingProfile::class, 'plant_species_id');
    }

    public function seasons(): HasMany
    {
        return $this->hasMany(PlantGrowingSeason::class, 'plant_species_id');
    }

    public function irrigationProfiles(): HasMany
    {
        return $this->hasMany(PlantIrrigationProfile::class, 'plant_species_id');
    }

    public function nutritionProfiles(): HasMany
    {
        return $this->hasMany(PlantNutritionProfile::class, 'plant_species_id');
    }

    public function treatments(): HasMany
    {
        return $this->hasMany(PlantTreatment::class, 'plant_species_id');
    }


    public function healthConditions(): BelongsToMany
    {
        return $this->belongsToMany(
            PlantHealthCondition::class,
            'plant_health_condition_species',
            'plant_species_id',
            'plant_health_condition_id'
        )->withPivot('susceptibility')->withTimestamps();
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where(
            'publication_status',
            'published'
        );
    }

    public function citations(): HasMany
    {
        return $this->hasMany(
            AgriculturalCitation::class,
            'citable_id'
        )->where(
            'citable_type',
            $this->getTable()
        );
    }

}