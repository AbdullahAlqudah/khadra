<?php

namespace App\Modules\Inventory\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockTransferService
{
    public function __construct(
        private readonly StockService $stock
    ) {}

    public function transfer(
        int $organization,
        int $sourceBalance,
        int $destinationBalance,
        int $quantity,
        string $requestKey,
        int $actor
    ): array {
        if ($sourceBalance === $destinationBalance) {
            throw ValidationException::withMessages([
                'destination' => 'Select a different warehouse.',
            ]);
        }

        if ($quantity <= 0 || $quantity > 1_000_000_000_000) {
            throw ValidationException::withMessages([
                'quantity' => 'Supply a valid positive quantity.',
            ]);
        }

        if (!preg_match('/\A[a-z0-9][a-z0-9_-]{0,35}\z/', $requestKey)) {
            throw ValidationException::withMessages([
                'request_key' => 'Invalid transfer request key.',
            ]);
        }

        return DB::transaction(function () use (
            $organization,
            $sourceBalance,
            $destinationBalance,
            $quantity,
            $requestKey,
            $actor
        ) {
            $balances = DB::table('stock_balances')
                ->where('organization_id', $organization)
                ->whereIn('id', [$sourceBalance, $destinationBalance])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            abort_unless($balances->count() === 2, 404);

            $source = $balances->get($sourceBalance);
            $destination = $balances->get($destinationBalance);

            if (
                $source->inventory_item_id !== $destination->inventory_item_id
                || $source->warehouse_id === $destination->warehouse_id
            ) {
                throw ValidationException::withMessages([
                    'destination' => 'Balances must represent the same item in different warehouses.',
                ]);
            }

            $activeWarehouses = DB::table('warehouses')
                ->where('organization_id', $organization)
                ->whereIn('id', [
                    $source->warehouse_id,
                    $destination->warehouse_id,
                ])
                ->where('is_active', true)
                ->count();

            if ($activeWarehouses !== 2) {
                throw ValidationException::withMessages([
                    'warehouse' => 'Both warehouses must be active.',
                ]);
            }

            $tracked = DB::table('stock_batches')
                ->whereIn('stock_balance_id', [
                    $sourceBalance,
                    $destinationBalance,
                ])
                ->where('quantity_milli', '>', 0)
                ->exists();

            if ($tracked) {
                throw ValidationException::withMessages([
                    'quantity' =>
                        'Batch allocation is required for tracked stock transfers.',
                ]);
            }

            $reason = "Warehouse transfer {$sourceBalance} to {$destinationBalance}";

            $this->stock->adjust(
                $organization,
                $sourceBalance,
                -$quantity,
                "transfer:{$requestKey}:out",
                $reason,
                $actor
            );

            $this->stock->adjust(
                $organization,
                $destinationBalance,
                $quantity,
                "transfer:{$requestKey}:in",
                $reason,
                $actor
            );

            return [
                'request_key' => $requestKey,
                'quantity_milli' => $quantity,
                'source' => DB::table('stock_balances')
                    ->where('id', $sourceBalance)->first(),
                'destination' => DB::table('stock_balances')
                    ->where('id', $destinationBalance)->first(),
            ];
        }, 3);
    }
}
