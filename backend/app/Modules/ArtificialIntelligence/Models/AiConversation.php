<?php

namespace App\Modules\ArtificialIntelligence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AiConversation extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'language',
        'status',
    ];

    protected static function booted(): void
    {
        static::creating(function ($model) {
            $model->public_id = (string) Str::ulid();
        });
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AiMessage::class);
    }
}