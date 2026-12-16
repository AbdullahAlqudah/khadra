<?php

namespace App\Modules\Partners\Services;

use App\Modules\Partners\Models\SupplierProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SupplierReservedStockGuard
{
    public function validate(
        SupplierProduct $product,
        array $data
    ): void {
        $reserved = (int) DB::table('supplier_order_reservations')
            ->where('supplier_product_id', $product->id)
            ->where('status', 'reserved')
            ->lockForUpdate()
            ->get(['quantity_milli'])
            ->sum('quantity_milli');

        if ($reserved === 0) {
            return;
        }

        $available = SupplierQuantityMath::scaled(
            (string) ($data['available_quantity']
                ?? $product->available_quantity)
        );

        if ($available < $reserved) {
            throw ValidationException::withMessages([
                'available_quantity' =>
                    'Quantity cannot be lower than reserved stock.',
            ]);
        }

        if (($data['status'] ?? $product->status) !== 'active'
            || (string) ($data['unit'] ?? $product->unit)
                !== (string) $product->unit
            || (int) ($data['currency_id'] ?? $product->currency_id)
                !== (int) $product->currency_id
            || (array_key_exists('product_variant_id', $data)
                && (int) $data['product_variant_id']
                    !== (int) $product->product_variant_id)) {
            throw ValidationException::withMessages([
                'supplier_product' =>
                    'Reserved products cannot change their stock identity.',
            ]);
        }
    }
}