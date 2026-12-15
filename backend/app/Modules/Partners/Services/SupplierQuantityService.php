<?php

namespace App\Modules\Partners\Services;

use App\Modules\Partners\Models\SupplierProduct;
use App\Modules\Partners\Models\SupplierQuantityMovement;
use Illuminate\Support\Str;
use LogicException;

final class SupplierQuantityService
{
    public function record(
        SupplierProduct $product,
        string $previous,
        ?int $actorId,
        bool $opening = false
    ): ?SupplierQuantityMovement {
        if ($product->getConnection()->transactionLevel() < 1) {
            throw new LogicException(
                'Quantity movements require an active transaction.'
            );
        }

        $current = (string) $product->available_quantity;

        $difference = SupplierQuantityMath::difference(
            $previous,
            $current
        );

        if (!$opening && $difference === '0.000') {
            return null;
        }

        $type = $opening
            ? 'opening'
            : (
                SupplierQuantityMath::scaled($current)
                    > SupplierQuantityMath::scaled($previous)
                    ? 'increase'
                    : 'decrease'
            );

        return SupplierQuantityMovement::create([
            'public_id' => (string) Str::ulid(),
            'supplier_product_id' => $product->id,
            'actor_user_id' => $actorId,
            'previous_quantity' => $previous,
            'new_quantity' => $current,
            'quantity_change' => $difference,
            'movement_type' => $type,
            'unit' => $product->unit,
            'created_at' => now(),
        ]);
    }
}