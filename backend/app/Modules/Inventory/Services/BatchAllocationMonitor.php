<?php

namespace App\Modules\Inventory\Services;

use Illuminate\Support\Facades\DB;

final class BatchAllocationMonitor
{
    public function __construct(
        private BatchAllocationIntegrityAudit $audit
    ) {}

    public function inspect(): array
    {
        return DB::transaction(function (): array {
            $report = $this->audit->inspect();

            $expiredHeld = DB::table(
                'stock_batch_allocations as a'
            )
                ->join(
                    'stock_batches as b',
                    'b.id',
                    '=',
                    'a.stock_batch_id'
                )
                ->where('a.status', 'held')
                ->where(
                    'b.expires_at',
                    '<',
                    now()->toDateString()
                )
                ->count();

            $unavailableHeld = DB::table(
                'stock_batch_allocations as a'
            )
                ->join(
                    'stock_batches as b',
                    'b.id',
                    '=',
                    'a.stock_batch_id'
                )
                ->where('a.status', 'held')
                ->where('b.status', '!=', 'available')
                ->count();

            $report['warnings']['expired_held_allocations']
                = $expiredHeld;

            $report['warnings']['unavailable_held_allocations']
                = $unavailableHeld;

            $report['counts']['consumed_allocations'] =
                DB::table('stock_batch_allocations')
                    ->where('status', 'consumed')
                    ->count();

            $report['counts']['released_allocations'] =
                DB::table('stock_batch_allocations')
                    ->where('status', 'released')
                    ->count();

            $report['counts']['expired_allocations'] =
                DB::table('stock_batch_allocations')
                    ->where('status', 'expired')
                    ->count();

            $report['status'] = !$report['healthy']
                ? 'attention_required'
                : (
                    array_sum($report['warnings']) > 0
                    ? 'warning'
                    : 'healthy'
                );

            return $report;
        }, 3);
    }
}