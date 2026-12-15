<?php

namespace App\Modules\Agriculture\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PlantVariety extends Model
{
    protected $table = 'plant_varieties';

    protected $fillable = [
        'plant_species_id',
        'name_ar',
        'name_en',
        'cultivar_name',
        'description_ar',
        'description_en',
        'maturity_days',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'maturity_days' => 'integer',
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


    public function species(): BelongsTo
    {
        return $this->belongsTo(PlantSpecies::class, 'plant_species_id');
    }

    public function growingProfiles(): HasMany
    {
        return $this->hasMany(PlantGrowingProfile::class, 'plant_variety_id');
    }


}