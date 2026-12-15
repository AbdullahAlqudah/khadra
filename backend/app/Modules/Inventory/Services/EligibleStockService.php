<?php

namespace App\Modules\Inventory\Services;

use Illuminate\Support\Facades\DB;

final class EligibleStockService
{
    public function inspect(
        int $organization,
        int $balanceId
    ): array {
        return DB::transaction(function () use (
            $organization,
            $balanceId
        ): array {
            $balance = DB::table('stock_balances')
                ->where('organization_id', $organization)
                ->where('id', $balanceId)
                ->lockForUpdate()
                ->first();

            abort_unless($balance, 404);

            $batches = DB::table('stock_batches')
                ->where('stock_balance_id', $balanceId)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $onHand = (int) $balance->on_hand_milli;
            $reserved = (int) $balance->reserved_milli;

            $eligible = 0;
            $expired = 0;
            $unavailable = 0;
            $allocated = 0;
            $consistent = $onHand >= $reserved
                && $reserved >= 0;

            if ($batches->isEmpty()) {
                $eligible = $consistent
                    ? $onHand - $reserved
                    : 0;
            } else {
                $held = DB::table('stock_batch_allocations as a')
                    ->join(
                        'stock_batches as b',
                        'b.id',
                        '=',
                        'a.stock_batch_id'
                    )
                    ->where('b.stock_balance_id', $balanceId)
                    ->where('a.status', 'held')
                    ->select([
                        'a.stock_batch_id',
                        'a.quantity_milli',
                    ])
                    ->lockForUpdate()
                    ->get();

                $allocated = (int) $held->sum('quantity_milli');

                $consistent = $consistent
                    && (int) $batches->sum('quantity_milli') === $onHand
                    && $allocated === $reserved;

                $byBatch = $held->groupBy('stock_batch_id');
                $today = now()->toDateString();

                foreach ($batches as $batch) {
                    $quantity = (int) $batch->quantity_milli;

                    $batchHeld = (int) $byBatch
                        ->get($batch->id, collect())
                        ->sum('quantity_milli');

                    if (
                        $quantity < 0
                        || $batchHeld < 0
                        || $batchHeld > $quantity
                    ) {
                        $consistent = false;
                        continue;
                    }

                    if (
                        $batch->expires_at !== null
                        && $batch->expires_at < $today
                    ) {
                        $expired += $quantity;
                        continue;
                    }

                    if ($batch->status !== 'available') {
                        $unavailable += $quantity;
                        continue;
                    }

                    $eligible += $quantity - $batchHeld;
                }
            }

            return [
                'tracked' => $batches->isNotEmpty(),
                'consistent' => $consistent,
                'on_hand_milli' => $onHand,
                'reserved_milli' => $reserved,
                'allocated_milli' => $allocated,
                'eligible_milli' => $consistent ? $eligible : 0,
                'expired_milli' => $expired,
                'unavailable_milli' => $unavailable,
                'checked_at' => now('UTC')->toISOString(),
            ];
        }, 3);
    }
}