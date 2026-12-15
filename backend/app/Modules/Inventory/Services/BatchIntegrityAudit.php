<?php

namespace App\Modules\Inventory\Services;

use Illuminate\Support\Facades\DB;

final class BatchIntegrityAudit
{
    public function inspect(): array
    {
        $violations = [];

        $totals = DB::table('stock_batches')
            ->select('stock_balance_id')
            ->selectRaw('SUM(quantity_milli) AS batch_total')
            ->groupBy('stock_balance_id');

        $excess = DB::table('stock_balances as b')
            ->joinSub(
                $totals,
                't',
                't.stock_balance_id',
                '=',
                'b.id'
            )
            ->whereColumn(
                't.batch_total',
                '>',
                'b.on_hand_milli'
            )->count();

        if ($excess > 0) {
            $violations[] = [
                'type' => 'batch_quantity_exceeds_stock',
                'count' => $excess,
            ];
        }

        $scope = DB::table('stock_batches as b')
            ->join(
                'goods_receipt_lines as l',
                'l.id',
                '=',
                'b.goods_receipt_line_id'
            )
            ->whereColumn(
                'b.stock_balance_id',
                '!=',
                'l.stock_balance_id'
            )->count();

        if ($scope > 0) {
            $violations[] = [
                'type' => 'batch_receipt_scope_mismatch',
                'count' => $scope,
            ];
        }

        $duplicates = DB::table('stock_batches')
            ->whereNotNull('goods_receipt_line_id')
            ->select('goods_receipt_line_id')
            ->groupBy('goods_receipt_line_id')
            ->havingRaw('COUNT(*) > 1');

        $duplicateCount = DB::query()
            ->fromSub($duplicates, 'duplicates')
            ->count();

        if ($duplicateCount > 0) {
            $violations[] = [
                'type' => 'duplicate_receipt_batch',
                'count' => $duplicateCount,
            ];
        }

        $today = now()->toDateString();
        $nextMonth = now()->addDays(30)->toDateString();

        $expired = DB::table('stock_batches')
            ->where('quantity_milli', '>', 0)
            ->where('expires_at', '<', $today)
            ->count();

        $expiring = DB::table('stock_batches')
            ->where('quantity_milli', '>', 0)
            ->whereBetween('expires_at', [
                $today,
                $nextMonth,
            ])->count();

        $missing = DB::table('goods_receipt_lines as l')
            ->where('l.accepted_milli', '>', 0)
            ->where(function ($query) {
                $query
                    ->whereNotNull('l.batch_number')
                    ->orWhereNotNull('l.manufactured_at')
                    ->orWhereNotNull('l.expires_at');
            })
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('stock_batches as b')
                    ->whereColumn(
                        'b.goods_receipt_line_id',
                        'l.id'
                    );
            })->count();

        return [
            'violations' => $violations,
            'warnings' => [
                'expired_stock_batches' => $expired,
                'expiring_stock_batches' => $expiring,
                'receipt_lines_without_batch' => $missing,
            ],
        ];
    }
}