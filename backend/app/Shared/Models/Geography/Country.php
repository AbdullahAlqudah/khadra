<?php

namespace App\Shared\Models\Geography;

use App\Shared\Models\BaseModel;
use App\Shared\Models\Addresses\Address;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends BaseModel
{
    protected $table = 'countries';

    protected $fillable = [
        'iso2',
        'iso3',
        'name_ar',
        'name_en',
        'phone_code',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function governorates(): HasMany
    {
        return $this->hasMany(Governorate::class);
    }

    public function organizations(): HasMany
    {
        return $this->hasMany(Organization::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }
}