<?php

namespace App\Modules\Procurement\Services;

use Illuminate\Support\Facades\DB;

final class ProcurementReceiptValuation
{
    public function summarize(
        int $organization,
        string $orderPublicId
    ): array {
        $order = DB::table('purchase_orders')
            ->where('organization_id', $organization)
            ->where('public_id', $orderPublicId)
            ->first();

        abort_unless($order, 404);

        $lines = DB::table('purchase_order_lines as pol')
            ->leftJoin('goods_receipt_lines as grl',
                'grl.purchase_order_line_id', '=', 'pol.id')
            ->where('pol.purchase_order_id', $order->id)
            ->groupBy(
                'pol.id',
                'pol.quantity_milli',
                'pol.unit_price'
            )
            ->select([
                'pol.id',
                'pol.quantity_milli',
                'pol.unit_price',
            ])
            ->selectRaw(
                'COALESCE(SUM(grl.accepted_milli), 0) AS accepted_milli'
            )
            ->selectRaw(
                'COALESCE(SUM(grl.rejected_milli), 0) AS rejected_milli'
            )
            ->selectRaw(
                'CAST(
                    COALESCE(SUM(grl.accepted_milli), 0)
                    * pol.unit_price / 1000
                    AS DECIMAL(30,9)
                ) AS accepted_base_value'
            )
            ->get();

        return [
            'order_public_id' => $order->public_id,
            'currency_id' => $order->currency_id,
            'lines' => $lines,
            'valuation_type' => 'accepted_goods_base_value',
            'financial_posting_enabled' => false,
            'includes_tax' => false,
            'includes_discount' => false,
        ];
    }
}