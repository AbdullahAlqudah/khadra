<?php

namespace App\Modules\Agriculture\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PlantGrowingSeason extends Model
{
    protected $table = 'plant_growing_seasons';

    protected $fillable = [
        'plant_species_id',
        'climate_zone_id',
        'country_code',
        'region',
        'growing_environment',
        'planting_start_month',
        'planting_end_month',
        'harvest_start_month',
        'harvest_end_month',
        'notes_ar',
        'notes_en',
    ];

    protected function casts(): array
    {
        return [
            'planting_start_month' => 'integer',
            'planting_end_month' => 'integer',
            'harvest_start_month' => 'integer',
            'harvest_end_month' => 'integer',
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

    public function climateZone(): BelongsTo
    {
        return $this->belongsTo(ClimateZone::class, 'climate_zone_id');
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