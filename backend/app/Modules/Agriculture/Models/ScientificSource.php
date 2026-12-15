<?php

namespace App\Modules\Agriculture\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ScientificSource extends Model
{
    protected $table = 'scientific_sources';

    protected $fillable = [
        'title',
        'publisher',
        'authors',
        'source_type',
        'language',
        'url',
        'doi',
        'published_on',
        'accessed_on',
    ];

    protected function casts(): array
    {
        return [
            'published_on' => 'date',
            'accessed_on' => 'date',
            'verified_at' => 'datetime',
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


    public function citations(): HasMany
    {
        return $this->hasMany(AgriculturalCitation::class, 'scientific_source_id');
    }


}