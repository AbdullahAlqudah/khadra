<?php

namespace App\Modules\Recommendations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class GrowingAdvisorSession extends Model
{
    protected $fillable = [
        'user_id',
        'input',
        'recommendations',
        'engine_version',
    ];

    protected function casts(): array
    {
        return [
            'input' => 'array',
            'recommendations' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Model $model): void {
            $model->public_id = (string) Str::ulid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}