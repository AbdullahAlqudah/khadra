<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Procurement\Services\ReceiptIntegrityRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ReceiptBatchService
{
    public function record(
        int $balanceId,
        int $receiptLineId,
        int $accepted,
        array $line
    ): void {
        if (DB::transactionLevel() < 1) {
            throw new \LogicException(
                'Receipt batch creation requires a transaction.'
            );
        }

        if ($accepted <= 0) {
            return;
        }

        $balance = DB::table('stock_balances')
            ->where('id', $balanceId)
            ->lockForUpdate()
            ->first();

        abort_unless($balance, 404);

        $rules = new ReceiptIntegrityRules();

        $tracked = DB::table('stock_batches')
            ->where('stock_balance_id', $balanceId)
            ->exists();

        if (
            !$tracked
            && !$rules->requiresBatch(
                $line['batch_number'] ?? null,
                $line['manufactured_at'] ?? null,
                $line['expires_at'] ?? null
            )
        ) {
            return;
        }

        $batches = DB::table('stock_batches')
            ->where('stock_balance_id', $balanceId)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id', 'quantity_milli']);

        $allocations = DB::table('stock_batch_allocations as a')
            ->join(
                'stock_batches as b',
                'b.id',
                '=',
                'a.stock_batch_id'
            )
            ->where('b.stock_balance_id', $balanceId)
            ->where('a.status', 'held')
            ->select('a.quantity_milli')
            ->lockForUpdate()
            ->get();

        if (!(new ReceiptTrackingPolicy())->permits(
            (int) $balance->on_hand_milli,
            $accepted,
            (int) $batches->sum('quantity_milli'),
            (int) $balance->reserved_milli,
            (int) $allocations->sum('quantity_milli')
        )) {
            throw ValidationException::withMessages([
                'batch' => 'Existing stock or reservations require reconciliation before tracked receipt.',
            ]);
        }

        $existing = DB::table('stock_batches')
            ->where('goods_receipt_line_id', $receiptLineId)
            ->exists();

        if ($existing) {
            throw ValidationException::withMessages([
                'batch' => 'Receipt line already has a stock batch.',
            ]);
        }

        DB::table('stock_batches')->insert([
            'public_id' => (string) Str::ulid(),
            'stock_balance_id' => $balanceId,
            'goods_receipt_line_id' => $receiptLineId,
            'batch_number' => $rules->batchNumber(
                $line['batch_number'] ?? null,
                $receiptLineId
            ),
            'manufactured_at' => $line['manufactured_at'] ?? null,
            'expires_at' => $line['expires_at'] ?? null,
            'quantity_milli' => $accepted,
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}