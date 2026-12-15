<?php

namespace App\Shared\Models\Settings;

use App\Models\User;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use stdClass;

class SystemSetting extends BaseModel
{
    protected $table = 'system_settings';

    protected $guarded = ['*'];

    protected $hidden = [
        'value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'object',
            'is_public' => 'boolean',
            'is_editable' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'updated_by_user_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForGroup(
        Builder $query,
        string $group
    ): Builder {
        return $query->where('group', $group);
    }

    public function scopePubliclyVisible(
        Builder $query
    ): Builder {
        return $query->where('is_public', true);
    }

    public function scopeEditable(
        Builder $query
    ): Builder {
        return $query->where('is_editable', true);
    }

    /*
    |--------------------------------------------------------------------------
    | Setting Helpers
    |--------------------------------------------------------------------------
    */

    public function isPublic(): bool
    {
        return (bool) $this->is_public;
    }

    public function isEditable(): bool
    {
        return (bool) $this->is_editable;
    }

    public function hasValidValueType(): bool
    {
        return match ($this->value_type) {

            'string' => is_string($this->value),

            'integer' => is_int($this->value),

            'decimal' => is_string($this->value)
                && preg_match(
                    '/^-?\d+(\.\d+)?$/D',
                    $this->value
                ) === 1,

            'boolean' => is_bool($this->value),

            'array' => is_array($this->value)
                && array_is_list($this->value),

            'object' => $this->value instanceof stdClass,

            'null' => $this->value === null,

            default => false,
        };
    }
}
