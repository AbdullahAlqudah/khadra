<?php

namespace App\Modules\ArtificialIntelligence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AiPlantDiagnosis extends Model
{
    protected $fillable = [
        'user_id',
        'plant_species_id',
        'image_path',
        'image_mime',
        'image_size',
        'symptoms',
        'language',
        'status',
        'result',
        'provider',
        'model',
        'requires_expert',
        'processed_at',
    ];

    protected $hidden = [
        'image_path',
    ];

    protected function casts(): array
    {
        return [
            'result' => 'array',
            'requires_expert' => 'boolean',
            'processed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function ($model) {
            $model->public_id = (string) Str::ulid();
        });
    }
}