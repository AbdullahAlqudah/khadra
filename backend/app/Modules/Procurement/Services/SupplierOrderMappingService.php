<?php

namespace App\Modules\Procurement\Services;

use App\Modules\Partners\Models\SupplierProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SupplierOrderMappingService
{
    public function validate(
        int $supplierId,
        int $variantId,
        int $currencyId,
        ?string $productPublicId,
        ?string $unit
    ): array {
        if ($productPublicId === null && $unit === null) {
            return [
                'supplier_product_id' => null,
                'supplier_unit' => null,
            ];
        }

        if (!$productPublicId || !$unit) {
            $this->invalid(
                'Supplier product and confirmed unit are both required.'
            );
        }

        $product = SupplierProduct::query()
            ->where('supplier_profile_id', $supplierId)
            ->where('public_id', $productPublicId)
            ->where('status', 'active')
            ->lockForUpdate()
            ->first();

        if (!$product || !ProcurementWorkflowRules::validMapping(
            $supplierId,
            (int) $product->supplier_profile_id,
            $variantId,
            (int) $product->product_variant_id,
            $currencyId,
            (int) $product->currency_id,
            $unit,
            $product->unit
        )) {
            $this->invalid(
                'Supplier product, currency, variant or unit mismatch.'
            );
        }

        return [
            'supplier_product_id' => $product->id,
            'supplier_unit' => $product->unit,
        ];
    }

    public function managed(int $orderId): bool
    {
        $lines = DB::table('purchase_order_lines')
            ->where('purchase_order_id', $orderId);

        $total = (clone $lines)->count();

        $mapped = (clone $lines)
            ->whereNotNull('supplier_product_id')
            ->whereNotNull('supplier_unit')
            ->count();

        $partiallyMapped = (clone $lines)
            ->where(function ($query) {
                $query->where(function ($query) {
                    $query->whereNotNull('supplier_product_id')
                        ->whereNull('supplier_unit');
                })->orWhere(function ($query) {
                    $query->whereNull('supplier_product_id')
                        ->whereNotNull('supplier_unit');
                });
            })
            ->exists();

        if ($partiallyMapped || ($mapped > 0 && $mapped !== $total)) {
            $this->invalid(
                'Mixed managed and unmanaged order lines are not allowed.'
            );
        }

        return $total > 0 && $mapped === $total;
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages([
            'supplier_product' => $message,
        ]);
    }
}