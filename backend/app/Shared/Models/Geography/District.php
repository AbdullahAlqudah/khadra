<?php

namespace App\Shared\Models\Geography;

use App\Shared\Models\BaseModel;
use App\Shared\Models\Addresses\Address;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class District extends BaseModel
{
    protected $table = 'districts';

    protected $fillable = [
        'governorate_id',
        'code',
        'name_ar',
        'name_en',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function localities(): HasMany
    {
        return $this->hasMany(Locality::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }
}