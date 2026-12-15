<?php

namespace App\Shared\Models\Addresses;

use App\Shared\Models\BaseModel;
use App\Shared\Traits\HasPublicId;
use App\Shared\Models\Geography\Country;
use App\Shared\Models\Geography\Governorate;
use App\Shared\Models\Geography\District;
use App\Shared\Models\Geography\Locality;
use App\Modules\Customers\Models\CustomerAddress;
use App\Modules\Organizations\Models\OrganizationAddress;
use App\Modules\Partners\Models\PartnerAddress;
use App\Modules\Organizations\Models\Branch;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Address extends BaseModel
{
    use HasPublicId;

    protected $table = 'addresses';

    protected $fillable = [
        'country_id',
        'governorate_id',
        'district_id',
        'locality_id',
        'street_name',
        'building_number',
        'floor_number',
        'apartment_number',
        'postal_code',
        'address_line',
        'landmark',
        'latitude',
        'longitude',
        'additional_details',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function locality(): BelongsTo
    {
        return $this->belongsTo(Locality::class);
    }

    public function customerAddresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }

    public function organizationAddresses(): HasMany
    {
        return $this->hasMany(
            OrganizationAddress::class
        );
    }

    public function partnerAddresses(): HasMany
    {
        return $this->hasMany(PartnerAddress::class);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null
            && $this->longitude !== null;
    }

    public function hasValidCoordinates(): bool
    {
        if (!$this->hasCoordinates()) {
            return false;
        }

        return $this->latitude >= -90
            && $this->latitude <= 90
            && $this->longitude >= -180
            && $this->longitude <= 180;
    }
}