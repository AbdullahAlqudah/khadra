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

    protected $appends = ['analysis_retry_available'];

    public function attempts()
    {
        return $this->hasMany(AiDiagnosisAttempt::class, 'ai_plant_diagnosis_id');
    }

    public function getAnalysisRetryAvailableAttribute(): bool
    {
        return $this->status === 'processing' && $this->updated_at !== null
            && $this->updated_at->lte(now()->subSeconds(180));
    }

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