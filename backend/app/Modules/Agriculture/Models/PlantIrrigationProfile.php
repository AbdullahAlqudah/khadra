<?php

namespace App\Modules\Agriculture\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PlantIrrigationProfile extends Model
{
    protected $table = 'plant_irrigation_profiles';

    protected $fillable = [
        'plant_species_id',
        'plant_growing_profile_id',
        'growth_stage',
        'irrigation_method',
        'crop_coefficient',
        'water_min_mm_per_day',
        'water_max_mm_per_day',
        'instructions_ar',
        'instructions_en',
    ];

    protected function casts(): array
    {
        return [
            'crop_coefficient' => 'decimal:3',
            'water_min_mm_per_day' => 'decimal:3',
            'water_max_mm_per_day' => 'decimal:3',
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

    public function growingProfile(): BelongsTo
    {
        return $this->belongsTo(PlantGrowingProfile::class, 'plant_growing_profile_id');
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