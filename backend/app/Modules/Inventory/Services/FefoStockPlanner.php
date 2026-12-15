<?php

namespace App\Modules\Inventory\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FefoStockPlanner
{
    public function __construct(
        private FefoAllocationPolicy $policy,
        private InventoryIntegrityRules $rules
    ) {}

    public function plan(
        int $organization,
        int $balanceId,
        int $quantity
    ): array {
        return DB::transaction(function () use (
            $organization,
            $balanceId,
            $quantity
        ): array {
            $balance = DB::table('stock_balances')
                ->where('organization_id', $organization)
                ->where('id', $balanceId)
                ->lockForUpdate()
                ->first();

            abort_unless($balance, 404);

            if (!$this->rules->canTransfer(
                (int) $balance->on_hand_milli,
                (int) $balance->reserved_milli,
                $quantity
            )) {
                throw ValidationException::withMessages([
                    'quantity_milli' =>
                        'Insufficient available stock.',
                ]);
            }

            $batches = DB::table('stock_batches')
                ->where('stock_balance_id', $balanceId)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($batches->isEmpty()) {
                throw ValidationException::withMessages([
                    'stock_balance_id' =>
                        'This balance has no tracked batches.',
                ]);
            }

            if ((int) $balance->reserved_milli !== 0) {
                throw ValidationException::withMessages([
                    'stock_balance_id' =>
                        'Batch reservations require reconciliation.',
                ]);
            }

            if (
                (int) $batches->sum('quantity_milli')
                !== (int) $balance->on_hand_milli
            ) {
                throw ValidationException::withMessages([
                    'stock_balance_id' =>
                        'Batch quantities do not reconcile with stock.',
                ]);
            }

            $input = $batches->map(
                static fn ($batch): array => [
                    'id' => (int) $batch->id,
                    'quantity_milli' =>
                        (int) $batch->quantity_milli,
                    'expires_at' => $batch->expires_at,
                    'status' => $batch->status,
                ]
            )->all();

            try {
                $allocations = $this->policy->allocate(
                    $input,
                    $quantity,
                    now()->toDateString()
                );
            } catch (\DomainException $exception) {
                throw ValidationException::withMessages([
                    'quantity_milli' =>
                        'Insufficient non-expired batch stock.',
                ]);
            }

            return [
                'stock_balance_id' => $balanceId,
                'requested_milli' => $quantity,
                'allocations' => $allocations,
                'committed' => false,
                'checked_at' => now('UTC')->toISOString(),
            ];
        }, 3);
    }
}