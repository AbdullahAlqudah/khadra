<?php

namespace App\Modules\Identity\Models;

use App\Models\User;
use App\Shared\Models\BaseModel;
use App\Shared\Models\Reference\Language;
use App\Shared\Models\Reference\Currency;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPreference extends BaseModel
{
    protected $table = 'user_preferences';

    protected $fillable = [
        'language_id',
        'currency_id',
        'timezone',
        'theme',
        'email_notifications',
        'sms_notifications',
        'push_notifications',
        'preferences',
    ];

    protected function casts(): array
    {
        return [
            'email_notifications' => 'boolean',
            'sms_notifications' => 'boolean',
            'push_notifications' => 'boolean',
            'preferences' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }
}