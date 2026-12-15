<?php

namespace App\Modules\Procurement\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Query\Builder;

final class SupplierPurchaseOrderService
{
    private function query(int $supplierId): Builder
    {
        return DB::table('purchase_orders as orders')
            ->join(
                'currencies',
                'currencies.id',
                '=',
                'orders.currency_id'
            )
            ->where('orders.supplier_profile_id', $supplierId)
            ->where('orders.status', '!=', 'draft');
    }

    private function columns(): array
    {
        return [
            'orders.public_id',
            'orders.reference',
            'orders.status',
            'orders.subtotal',
            'orders.grand_total',
            'orders.expected_delivery_at',
            'orders.ordered_at',
            'orders.created_at',
            'currencies.code as currency',
        ];
    }

    public function index(
        int $supplierId,
        string $search = '',
        int $page = 1
    ) {
        $query = $this->query($supplierId);

        if ($search !== '') {
            $query->where(
                'orders.reference',
                'like',
                '%'.$search.'%'
            );
        }

        return $query
            ->orderByDesc('orders.id')
            ->paginate(
                20,
                $this->columns(),
                'page',
                $page
            );
    }

    public function show(
        int $supplierId,
        string $publicId
    ): array {
        $order = $this->query($supplierId)
            ->where('orders.public_id', $publicId)
            ->first([
                'orders.id',
                ...$this->columns(),
            ]);

        abort_unless($order, 404);

        $lines = DB::table('purchase_order_lines as line')
            ->join(
                'product_variants as variant',
                'variant.id',
                '=',
                'line.product_variant_id'
            )
            ->where('line.purchase_order_id', $order->id)
            ->orderBy('line.id')
            ->get([
                'variant.sku',
                'variant.name_ar',
                'variant.name_en',
                'line.quantity_milli',
                'line.received_milli',
                'line.unit_price',
                'line.tax_amount',
                'line.discount_amount',
                'line.line_total',
            ]);

        unset($order->id);

        return [
            'order' => $order,
            'lines' => $lines,
        ];
    }
}