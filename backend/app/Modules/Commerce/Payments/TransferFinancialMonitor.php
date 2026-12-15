<?php

namespace App\Modules\Commerce\Payments;

use Illuminate\Support\Facades\DB;

final class TransferFinancialMonitor
{
    public function inspect(): array
    {
        $groups = DB::table('payment_transfer_records')
            ->select('provider', 'currency', 'status')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(amount_minor) as amount_minor')
            ->groupBy('provider', 'currency', 'status')
            ->orderBy('provider')
            ->orderBy('currency')
            ->orderBy('status')
            ->get();

        return [
            'groups' => $groups,

            'awaiting_review' =>
                DB::table('payment_transfer_records')
                    ->whereIn('status', [
                        'submitted',
                        'under_review',
                    ])
                    ->count(),

            'awaiting_reconciliation' =>
                DB::table('payment_transfer_records')
                    ->where('status', 'statement_matched')
                    ->count(),

            'expired_order_transfers' =>
                DB::table('payment_transfer_records as t')
                    ->join(
                        'marketplace_orders as o',
                        'o.id',
                        '=',
                        't.marketplace_order_id'
                    )
                    ->whereIn('t.status', [
                        'submitted',
                        'under_review',
                        'statement_matched',
                    ])
                    ->where('o.expires_at', '<=', now()->utc())
                    ->count(),

            'verified_revenue_available' => false,

            'checked_at' => now()->toIso8601String(),
        ];
    }
}