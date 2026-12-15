<?php

namespace App\Modules\Customers\Models;

use App\Shared\Models\BaseModel;
use App\Shared\Models\Addresses\Address;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerAddress extends BaseModel
{
    protected $table = 'customer_addresses';

    protected $fillable = [
        'label',
        'recipient_name',
        'recipient_phone',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function isDefault(): bool
    {
        return $this->is_default;
    }

    public function isActive(): bool
    {
        return $this->is_active;
    }

    public function isShipping(): bool
    {
        return $this->address_type === 'shipping';
    }

    public function isBilling(): bool
    {
        return $this->address_type === 'billing';
    }
}