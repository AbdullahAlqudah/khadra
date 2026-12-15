<?php

namespace App\Modules\Agriculture\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PlantHealthCondition extends Model
{
    protected $table = 'plant_health_conditions';

    protected $fillable = [
        'slug',
        'name_ar',
        'name_en',
        'scientific_name',
        'condition_type',
        'severity',
        'description_ar',
        'description_en',
        'symptoms_ar',
        'symptoms_en',
        'causes_ar',
        'causes_en',
        'prevention_ar',
        'prevention_en',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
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


    public function treatments(): HasMany
    {
        return $this->hasMany(PlantTreatment::class, 'plant_health_condition_id');
    }


    public function species(): BelongsToMany
    {
        return $this->belongsToMany(
            PlantSpecies::class,
            'plant_health_condition_species',
            'plant_health_condition_id',
            'plant_species_id'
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