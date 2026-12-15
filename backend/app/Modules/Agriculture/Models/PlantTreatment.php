<?php

namespace App\Modules\Agriculture\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PlantTreatment extends Model
{
    protected $table = 'plant_treatments';

    protected $fillable = [
        'plant_health_condition_id',
        'plant_species_id',
        'treatment_type',
        'name_ar',
        'name_en',
        'instructions_ar',
        'instructions_en',
        'warnings_ar',
        'warnings_en',
        'requires_specialist',
    ];

    protected function casts(): array
    {
        return [
            'requires_specialist' => 'boolean',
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


    public function condition(): BelongsTo
    {
        return $this->belongsTo(PlantHealthCondition::class, 'plant_health_condition_id');
    }

    public function species(): BelongsTo
    {
        return $this->belongsTo(PlantSpecies::class, 'plant_species_id');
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