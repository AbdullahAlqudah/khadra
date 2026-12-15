<?php

namespace App\Modules\Partners\Models;

use App\Modules\Partners\Models\Profiles\SupplierProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierProduct extends Model
{
    protected $fillable = [
        'public_id',
        'supplier_profile_id',
        'currency_id',
        'product_variant_id',
        'sku',
        'name_ar',
        'name_en',
        'description',
        'unit',
        'unit_price',
        'available_quantity',
        'minimum_order_quantity',
        'lead_time_days',
        'status',
    ];

    protected $hidden = [
        'id',
        'supplier_profile_id',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:6',
            'available_quantity' => 'decimal:3',
            'minimum_order_quantity' => 'decimal:3',
            'lead_time_days' => 'integer',
        ];
    }

    public function currencyCode(): BelongsTo
    {
        return $this->belongsTo(
            SupplierProductCurrency::class,
            'currency_id'
        );
    }

    public function supplierProfile(): BelongsTo
    {
        return $this->belongsTo(SupplierProfile::class);
    }
}