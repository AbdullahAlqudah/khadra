<?php

namespace App\Modules\Agriculture\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ClimateZone extends Model
{
    protected $table = 'climate_zones';

    protected $fillable = [
        'code',
        'classification_system',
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


    public function growingProfiles(): HasMany
    {
        return $this->hasMany(PlantGrowingProfile::class, 'climate_zone_id');
    }

    public function seasons(): HasMany
    {
        return $this->hasMany(PlantGrowingSeason::class, 'climate_zone_id');
    }


}