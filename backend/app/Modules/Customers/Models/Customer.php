<?php

namespace App\Modules\Customers\Models;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Shared\Models\BaseModel;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends BaseModel
{
    use HasPublicId;

    protected $table = 'customers';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(
            Organization::class
        );
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(
            CustomerAddress::class
        );
    }

    public function activeAddresses(): HasMany
    {
        return $this->addresses()
            ->where('is_active', true);
    }

    public function shippingAddresses(): HasMany
    {
        return $this->activeAddresses()
            ->where('address_type', 'shipping');
    }

    public function billingAddresses(): HasMany
    {
        return $this->activeAddresses()
            ->where('address_type', 'billing');
    }

    public function defaultAddresses(): HasMany
    {
        return $this->activeAddresses()
            ->where('is_default', true);
    }

    public function isIndividual(): bool
    {
        return $this->customer_type === 'individual';
    }

    public function isOrganization(): bool
    {
        return $this->customer_type === 'organization';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function hasValidOwnership(): bool
    {
        return (
            $this->isIndividual()
            && $this->user_id !== null
            && $this->organization_id === null
        ) || (
            $this->isOrganization()
            && $this->organization_id !== null
            && $this->user_id === null
        );
    }

    public function getDisplayNameAttribute(): ?string
    {
        if ($this->isIndividual()) {
            return $this->user?->name;
        }

        if ($this->isOrganization()) {
            return $this->organization?->commercial_name
                ?? $this->organization?->legal_name;
        }

        return null;
    }
}