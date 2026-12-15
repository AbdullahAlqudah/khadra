<?php

namespace App\Modules\Organizations\Models;

use App\Shared\Models\BaseModel;
use App\Shared\Models\Addresses\Address;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationAddress extends BaseModel
{
    protected $table = 'organization_addresses';

    protected $fillable = [
        'label',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(
            Organization::class
        );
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
}