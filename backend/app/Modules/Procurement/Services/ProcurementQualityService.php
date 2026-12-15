<?php

namespace App\Modules\Procurement\Services;

use Illuminate\Support\Facades\DB;

final class ProcurementQualityService
{
    public function inspect(): array
    {
        $quantities = DB::table('goods_receipt_lines as l')
            ->join(
                'goods_receipts as r',
                'r.id',
                '=',
                'l.goods_receipt_id'
            )
            ->where('r.status', 'posted')
            ->selectRaw(
                'COALESCE(SUM(l.received_milli), 0) AS received'
            )
            ->selectRaw(
                'COALESCE(SUM(l.accepted_milli), 0) AS accepted'
            )
            ->selectRaw(
                'COALESCE(SUM(l.rejected_milli), 0) AS rejected'
            )
            ->first();

        $received = (int) $quantities->received;
        $accepted = (int) $quantities->accepted;
        $rejected = (int) $quantities->rejected;

        return [
            'received_milli' => $received,
            'accepted_milli' => $accepted,
            'rejected_milli' => $rejected,

            'acceptance_rate' => $received > 0
                ? round($accepted / $received * 100, 2)
                : null,

            'rejection_rate' => $received > 0
                ? round($rejected / $received * 100, 2)
                : null,

            'open_orders' => DB::table('purchase_orders')
                ->whereIn('status', [
                    'ordered',
                    'partially_received',
                ])->count(),

            'overdue_orders' => DB::table('purchase_orders')
                ->whereIn('status', [
                    'ordered',
                    'partially_received',
                ])
                ->where(
                    'expected_delivery_at',
                    '<',
                    now()->toDateString()
                )->count(),

            'completed_orders' => DB::table('purchase_orders')
                ->where('status', 'received')
                ->count(),

            'posted_receipts' => DB::table('goods_receipts')
                ->where('status', 'posted')
                ->count(),
        ];
    }
}