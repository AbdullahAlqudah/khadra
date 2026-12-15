<?php

namespace App\Modules\Procurement\Services;

use Illuminate\Support\Facades\DB;

final class ProcurementIntegrityAudit
{
    public function inspect(): array
    {
        $violations = [];

        $this->add(
            $violations,
            'receipt_quantity_mismatch',
            DB::table('goods_receipt_lines')
                ->where(function ($query) {
                    $query
                        ->where('received_milli', '<=', 0)
                        ->orWhereRaw(
                            'received_milli <> accepted_milli + rejected_milli'
                        );
                })->count()
        );

        $this->add(
            $violations,
            'receipt_order_scope_mismatch',
            DB::table('goods_receipt_lines as l')
                ->join(
                    'goods_receipts as r',
                    'r.id',
                    '=',
                    'l.goods_receipt_id'
                )
                ->join(
                    'purchase_order_lines as p',
                    'p.id',
                    '=',
                    'l.purchase_order_line_id'
                )
                ->whereColumn(
                    'r.purchase_order_id',
                    '!=',
                    'p.purchase_order_id'
                )->count()
        );

        $this->add(
            $violations,
            'receipt_organization_mismatch',
            DB::table('goods_receipts as r')
                ->join(
                    'purchase_orders as p',
                    'p.id',
                    '=',
                    'r.purchase_order_id'
                )
                ->where(function ($query) {
                    $query
                        ->whereColumn(
                            'r.organization_id',
                            '!=',
                            'p.organization_id'
                        )
                        ->orWhereColumn(
                            'r.warehouse_id',
                            '!=',
                            'p.warehouse_id'
                        );
                })->count()
        );

        $received = DB::table('goods_receipt_lines as l')
            ->join(
                'goods_receipts as r',
                'r.id',
                '=',
                'l.goods_receipt_id'
            )
            ->where('r.status', 'posted')
            ->select('l.purchase_order_line_id')
            ->selectRaw('SUM(l.received_milli) AS total_received')
            ->groupBy('l.purchase_order_line_id');

        $this->add(
            $violations,
            'purchase_receipt_total_mismatch',
            DB::table('purchase_order_lines as p')
                ->leftJoinSub(
                    $received,
                    'r',
                    'r.purchase_order_line_id',
                    '=',
                    'p.id'
                )
                ->whereRaw(
                    'p.received_milli <> COALESCE(r.total_received, 0)'
                )->count()
        );

        $this->add(
            $violations,
            'accepted_receipt_without_balance',
            DB::table('goods_receipt_lines')
                ->where('accepted_milli', '>', 0)
                ->whereNull('stock_balance_id')
                ->count()
        );

        $this->add(
            $violations,
            'receipt_balance_scope_mismatch',
            DB::table('goods_receipt_lines as l')
                ->join(
                    'goods_receipts as r',
                    'r.id',
                    '=',
                    'l.goods_receipt_id'
                )
                ->join(
                    'stock_balances as b',
                    'b.id',
                    '=',
                    'l.stock_balance_id'
                )
                ->join(
                    'inventory_items as i',
                    'i.id',
                    '=',
                    'b.inventory_item_id'
                )
                ->join(
                    'purchase_order_lines as p',
                    'p.id',
                    '=',
                    'l.purchase_order_line_id'
                )
                ->where(function ($query) {
                    $query
                        ->whereColumn(
                            'b.organization_id',
                            '!=',
                            'r.organization_id'
                        )
                        ->orWhereColumn(
                            'b.warehouse_id',
                            '!=',
                            'r.warehouse_id'
                        )
                        ->orWhereColumn(
                            'i.product_variant_id',
                            '!=',
                            'p.product_variant_id'
                        );
                })->count()
        );

        // Aggregate by receipt and balance so both legacy
        // receipt keys and new line-specific keys are supported.

        $expected = DB::table('goods_receipt_lines as l')
            ->join(
                'goods_receipts as r',
                'r.id',
                '=',
                'l.goods_receipt_id'
            )
            ->where('r.status', 'posted')
            ->where('l.accepted_milli', '>', 0)
            ->whereNotNull('l.stock_balance_id')
            ->select(
                'r.public_id',
                'l.stock_balance_id'
            )
            ->selectRaw(
                'SUM(l.accepted_milli) AS expected_quantity'
            )
            ->groupBy(
                'r.public_id',
                'l.stock_balance_id'
            );

        $mismatch = DB::query()
            ->fromSub($expected, 'e')
            ->whereRaw(
                "e.expected_quantity <> (
                    SELECT COALESCE(SUM(m.on_hand_delta_milli), 0)
                    FROM stock_movements m
                    WHERE m.stock_balance_id = e.stock_balance_id
                    AND m.kind = 'purchase_receipt'
                    AND (
                        m.request_key = CONCAT(
                            'purchase-receipt:',
                            LOWER(e.public_id)
                        )
                        OR m.request_key LIKE CONCAT(
                            'purchase-receipt:',
                            LOWER(e.public_id),
                            ':%'
                        )
                    )
                )"
            )->count();

        $this->add(
            $violations,
            'receipt_stock_movement_mismatch',
            $mismatch
        );

        return $violations;
    }

    private function add(
        array &$violations,
        string $type,
        int $count
    ): void {
        if ($count > 0) {
            $violations[] = [
                'type' => $type,
                'count' => $count,
            ];
        }
    }
}