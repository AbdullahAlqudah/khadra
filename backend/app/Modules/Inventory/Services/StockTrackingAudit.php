<?php

namespace App\Modules\Inventory\Services;

use Illuminate\Support\Facades\DB;

final class StockTrackingAudit
{
    public function inspect(): array
    {
        $batchTotals = DB::table('stock_batches')
            ->select('stock_balance_id')
            ->selectRaw('SUM(quantity_milli) AS batch_total')
            ->groupBy('stock_balance_id');

        $mixed = DB::table('stock_balances as s')
            ->joinSub(
                $batchTotals,
                'b',
                'b.stock_balance_id',
                '=',
                's.id'
            )
            ->whereColumn(
                's.on_hand_milli',
                '!=',
                'b.batch_total'
            )
            ->count();

        $heldTotals = DB::table('stock_batch_allocations as a')
            ->join(
                'stock_batches as b',
                'b.id',
                '=',
                'a.stock_batch_id'
            )
            ->where('a.status', 'held')
            ->select('b.stock_balance_id')
            ->selectRaw('SUM(a.quantity_milli) AS held_total')
            ->groupBy('b.stock_balance_id');

        $unallocated = DB::table('stock_balances as s')
            ->joinSub(
                $batchTotals,
                'b',
                'b.stock_balance_id',
                '=',
                's.id'
            )
            ->leftJoinSub(
                $heldTotals,
                'h',
                'h.stock_balance_id',
                '=',
                's.id'
            )
            ->whereRaw(
                's.reserved_milli <> COALESCE(h.held_total, 0)'
            )
            ->count();

        $violations = [];

        if ($mixed > 0) {
            $violations[] = [
                'type' => 'tracked_stock_quantity_mismatch',
                'count' => $mixed,
            ];
        }

        if ($unallocated > 0) {
            $violations[] = [
                'type' => 'tracked_reservation_quantity_mismatch',
                'count' => $unallocated,
            ];
        }

        return [
            'healthy' => $violations === [],
            'violations' => $violations,
            'mixed_balances' => $mixed,
            'unallocated_balances' => $unallocated,
        ];
    }
}