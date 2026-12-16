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
            'currencies.decimal_places as currency_decimal_places',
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

        $reservations = DB::table('supplier_order_reservations as reservation')
            ->join(
                'purchase_order_lines as line',
                'line.id',
                '=',
                'reservation.purchase_order_line_id'
            )
            ->join(
                'supplier_products as product',
                'product.id',
                '=',
                'reservation.supplier_product_id'
            )
            ->where('line.purchase_order_id', $order->id)
            ->where('product.supplier_profile_id', $supplierId)
            ->orderBy('reservation.id')
            ->get([
                'reservation.public_id',
                'reservation.quantity_milli',
                'reservation.status',
                'reservation.reserved_at',
                'reservation.dispatched_at',
                'reservation.released_at',
                'product.sku',
                'product.name_ar',
                'product.name_en',
                'product.unit',
            ]);

        $financial = DB::table('procurement_payables')
            ->where('purchase_order_id', $order->id)
            ->where('supplier_profile_id', $supplierId)
            ->first([
                'id',
                'public_id',
                'accepted_amount_minor',
                'paid_amount_minor',
                'outstanding_amount_minor',
                'status',
                'updated_at',
            ]);

        $payments = collect();

        if ($financial) {
            $payments = DB::table('procurement_payment_records')
                ->where('procurement_payable_id', $financial->id)
                ->orderByDesc('id')
                ->get([
                    'public_id',
                    'amount_minor',
                    'payment_channel',
                    'status',
                    'created_at',
                    'reviewed_at',
                ]);

            unset($financial->id);
        }

        unset($order->id);

        return [
            'order' => $order,
            'lines' => $lines,
            'reservations' => $reservations,
            'financial_summary' => $financial,
            'payments' => $payments,
            'financial_posting_enabled' => false,
        ];
    }
}