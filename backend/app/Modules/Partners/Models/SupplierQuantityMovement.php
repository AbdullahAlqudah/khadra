<?php

namespace App\Modules\Partners\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierQuantityMovement extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'public_id',
        'supplier_product_id',
        'actor_user_id',
        'previous_quantity',
        'new_quantity',
        'quantity_change',
        'movement_type',
        'unit',
        'created_at',
    ];

    protected $hidden = [
        'id',
        'supplier_product_id',
        'actor_user_id',
    ];

    protected function casts(): array
    {
        return [
            'previous_quantity' => 'decimal:3',
            'new_quantity' => 'decimal:3',
            'quantity_change' => 'decimal:3',
            'created_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(
            SupplierProduct::class,
            'supplier_product_id'
        );
    }
}