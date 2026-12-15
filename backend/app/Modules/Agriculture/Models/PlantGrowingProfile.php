<?php

namespace App\Modules\Agriculture\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PlantGrowingProfile extends Model
{
    protected $table = 'plant_growing_profiles';

    protected $fillable = [
        'plant_species_id',
        'plant_variety_id',
        'soil_type_id',
        'climate_zone_id',
        'growing_environment',
        'temperature_min_c',
        'temperature_max_c',
        'temperature_optimal_c',
        'soil_ph_min',
        'soil_ph_max',
        'humidity_min_percent',
        'humidity_max_percent',
        'sunlight_hours_min',
        'sunlight_hours_max',
        'plant_spacing_cm',
        'row_spacing_cm',
        'requires_good_drainage',
        'frost_tolerant',
        'notes_ar',
        'notes_en',
    ];

    protected function casts(): array
    {
        return [
            'temperature_min_c' => 'decimal:2',
            'temperature_max_c' => 'decimal:2',
            'temperature_optimal_c' => 'decimal:2',
            'soil_ph_min' => 'decimal:2',
            'soil_ph_max' => 'decimal:2',
            'humidity_min_percent' => 'decimal:2',
            'humidity_max_percent' => 'decimal:2',
            'sunlight_hours_min' => 'decimal:2',
            'sunlight_hours_max' => 'decimal:2',
            'plant_spacing_cm' => 'integer',
            'row_spacing_cm' => 'integer',
            'requires_good_drainage' => 'boolean',
            'frost_tolerant' => 'boolean',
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


    public function species(): BelongsTo
    {
        return $this->belongsTo(PlantSpecies::class, 'plant_species_id');
    }

    public function variety(): BelongsTo
    {
        return $this->belongsTo(PlantVariety::class, 'plant_variety_id');
    }

    public function soilType(): BelongsTo
    {
        return $this->belongsTo(SoilType::class, 'soil_type_id');
    }

    public function climateZone(): BelongsTo
    {
        return $this->belongsTo(ClimateZone::class, 'climate_zone_id');
    }

    public function irrigationProfiles(): HasMany
    {
        return $this->hasMany(PlantIrrigationProfile::class, 'plant_growing_profile_id');
    }

    public function nutritionProfiles(): HasMany
    {
        return $this->hasMany(PlantNutritionProfile::class, 'plant_growing_profile_id');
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