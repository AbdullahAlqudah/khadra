<?php

namespace App\Modules\Partners\Services;

use Illuminate\Support\Facades\Schema;

class SupplierSchemaAudit
{
    public function inspect(): array
    {
        $required = [
            'supplier_products' => [
                'id',
                'public_id',
                'supplier_profile_id',
                'currency_id',
                'product_variant_id',
                'sku',
                'name_ar',
                'name_en',
                'unit',
                'unit_price',
                'available_quantity',
                'minimum_order_quantity',
                'lead_time_days',
                'status',
            ],
            'supplier_profiles' => [
                'id',
                'partner_activity_id',
            ],
            'partner_activities' => [
                'id',
                'public_id',
            ],
            'currencies' => [
                'id',
                'code',
                'name_ar',
                'name_en',
                'is_active',
            ],
            'product_variants' => [
                'id',
                'sku',
                'name_ar',
                'name_en',
                'is_active',
            ],
            'purchase_order_lines' => [
                'purchase_order_id',
                'product_variant_id',
                'quantity_milli',
                'received_milli',
                'unit_price',
                'tax_amount',
                'discount_amount',
                'line_total',
            ],
            'purchase_orders' => [
                'subtotal',
                'expected_delivery_at',
                'ordered_at',
                'id',
                'public_id',
                'supplier_profile_id',
                'currency_id',
                'reference',
                'status',
                'grand_total',
                'created_at',
            ],
        ];

        $missing = [];

        foreach ($required as $table => $columns) {
            if (!Schema::hasTable($table)) {
                $missing[] = $table;
                continue;
            }

            foreach ($columns as $column) {
                if (!Schema::hasColumn($table, $column)) {
                    $missing[] = "{$table}.{$column}";
                }
            }
        }

        return [
            'healthy' => count($missing) === 0,
            'missing' => $missing,
        ];
    }
}