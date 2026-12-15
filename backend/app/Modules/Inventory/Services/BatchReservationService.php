<?php

namespace App\Modules\Inventory\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class BatchReservationService
{
    public function __construct(
        private FefoAllocationPolicy $policy,
        private BatchAllocationLifecycle $lifecycle
    ) {}

    public function allocate(
        object $balance,
        int $reservationId,
        int $quantity
    ): void {
        $this->requireTransaction();

        $batches = DB::table('stock_batches')
            ->where('stock_balance_id', $balance->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($batches->isEmpty()) {
            return;
        }

        if (!$this->lifecycle->validQuantity($quantity)) {
            $this->fail('Invalid reservation quantity.');
        }

        if (
            (int) $batches->sum('quantity_milli')
            !== (int) $balance->on_hand_milli
        ) {
            $this->fail(
                'Tracked stock quantities require reconciliation.'
            );
        }

        $held = DB::table('stock_batch_allocations as a')
            ->join(
                'stock_batches as b',
                'b.id',
                '=',
                'a.stock_batch_id'
            )
            ->where('b.stock_balance_id', $balance->id)
            ->where('a.status', 'held')
            ->select([
                'a.id',
                'a.stock_batch_id',
                'a.quantity_milli',
            ])
            ->lockForUpdate()
            ->get();

        if (
            (int) $held->sum('quantity_milli')
            !== (int) $balance->reserved_milli
        ) {
            $this->fail(
                'Existing reservations require batch reconciliation.'
            );
        }

        $heldByBatch = $held->groupBy('stock_batch_id');

        $input = [];

        foreach ($batches as $batch) {
            $reserved = (int) $heldByBatch
                ->get($batch->id, collect())
                ->sum('quantity_milli');

            try {
                $available = $this->lifecycle->available(
                    (int) $batch->quantity_milli,
                    $reserved
                );
            } catch (\DomainException $exception) {
                $this->fail(
                    'Invalid existing batch allocation.'
                );
            }

            $input[] = [
                'id' => (int) $batch->id,
                'quantity_milli' => $available,
                'expires_at' => $batch->expires_at,
                'status' => $batch->status,
            ];
        }

        try {
            $allocations = $this->policy->allocate(
                $input,
                $quantity,
                now()->toDateString()
            );
        } catch (\DomainException|\InvalidArgumentException $exception) {
            $this->fail(
                'Insufficient eligible non-expired batch stock.'
            );
        }

        $rows = [];

        foreach ($allocations as $allocation) {
            $rows[] = [
                'stock_reservation_id' => $reservationId,
                'stock_batch_id' => $allocation['batch_id'],
                'quantity_milli' => $allocation['quantity_milli'],
                'status' => 'held',
                'resolved_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::table('stock_batch_allocations')->insert($rows);
    }

    public function resolve(
        object $balance,
        object $reservation,
        string $status
    ): void {
        $this->requireTransaction();

        if (!in_array(
            $status,
            BatchAllocationLifecycle::TERMINAL,
            true
        )) {
            $this->fail('Invalid allocation transition.');
        }

        $batches = DB::table('stock_batches')
            ->where('stock_balance_id', $balance->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $allocations = DB::table('stock_batch_allocations')
            ->where(
                'stock_reservation_id',
                $reservation->id
            )
            ->orderBy('stock_batch_id')
            ->lockForUpdate()
            ->get();

        if ($allocations->isEmpty()) {
            if (
                $batches->isNotEmpty()
                && $status === 'consumed'
            ) {
                $this->fail(
                    'Tracked reservation has no batch allocation.'
                );
            }

            return;
        }

        if (!$this->lifecycle->matchesReservation(
            (int) $reservation->quantity_milli,
            $allocations->map(
                static fn ($allocation): int =>
                    (int) $allocation->quantity_milli
            )->all()
        )) {
            $this->fail(
                'Allocation quantity does not match reservation.'
            );
        }

        if (
            $status === 'consumed'
            && (int) $batches->sum('quantity_milli')
                !== (int) $balance->on_hand_milli
        ) {
            $this->fail(
                'Batch quantities require reconciliation.'
            );
        }

        foreach ($allocations as $allocation) {
            $batch = $batches->get(
                $allocation->stock_batch_id
            );

            if (
                !$batch
                || $allocation->status !== 'held'
                || !$this->lifecycle->canTransition(
                    $allocation->status,
                    $status
                )
            ) {
                $this->fail(
                    'Invalid batch allocation state or scope.'
                );
            }

            if ($status !== 'consumed') {
                continue;
            }

            if (
                $batch->status !== 'available'
                || (
                    $batch->expires_at !== null
                    && $batch->expires_at < now()->toDateString()
                )
            ) {
                $this->fail(
                    'Allocated stock is expired or unavailable.'
                );
            }

            $remaining = (int) $batch->quantity_milli
                - (int) $allocation->quantity_milli;

            $otherHeld = DB::table('stock_batch_allocations')
                ->where('stock_batch_id', $batch->id)
                ->where('status', 'held')
                ->where('id', '!=', $allocation->id)
                ->lockForUpdate()
                ->get(['quantity_milli'])
                ->sum('quantity_milli');

            if (
                $remaining < 0
                || $remaining < (int) $otherHeld
            ) {
                $this->fail(
                    'Batch quantity cannot satisfy allocation.'
                );
            }

            DB::table('stock_batches')
                ->where('id', $batch->id)
                ->update([
                    'quantity_milli' => $remaining,
                    'status' => $remaining === 0
                        ? 'depleted'
                        : $batch->status,
                    'updated_at' => now(),
                ]);
        }

        DB::table('stock_batch_allocations')
            ->where(
                'stock_reservation_id',
                $reservation->id
            )
            ->where('status', 'held')
            ->update([
                'status' => $status,
                'resolved_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function requireTransaction(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new \LogicException(
                'Batch reservation requires a transaction.'
            );
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'stock' => $message,
        ]);
    }
}