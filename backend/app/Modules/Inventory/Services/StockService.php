<?php

namespace App\Modules\Inventory\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockService
{
    private const MAX_QUANTITY = 1_000_000_000_000;

    public function adjust(int $organization, int $balanceId, int $delta, string $key, string $reason, int $actor): void
    {
        if (str_starts_with($key, 'purchase-receipt:')) {
            throw ValidationException::withMessages(['request_key' => 'This request key prefix is reserved for procurement.']);
        }
        $this->changeOnHand($organization, $balanceId, $delta, $key, $reason, $actor, 'adjustment');
    }

    public function receivePurchase(int $organization, int $balanceId, int $quantity, string $receipt, int $actor): void
    {
        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => 'Receipt quantity must be positive.']);
        }
        $this->changeOnHand($organization, $balanceId, $quantity, 'purchase-receipt:'.strtolower($receipt), 'Purchase order goods receipt', $actor, 'purchase_receipt');
    }

    private function changeOnHand(int $organization, int $balanceId, int $delta, string $key, string $reason, int $actor, string $kind): void
    {
        $this->validateRequest($delta, $key);
        if (trim($reason) === '' || mb_strlen($reason) > 255) {
            throw ValidationException::withMessages(['reason' => 'Supply a stock adjustment reason of at most 255 characters.']);
        }

        DB::transaction(function () use ($organization, $balanceId, $delta, $key, $reason, $actor, $kind) {
            $balance = $this->lock($organization, $balanceId);
            $existing = DB::table('stock_movements')->where('stock_balance_id', $balanceId)
                ->where('request_key', $key)->lockForUpdate()->first();

            if ($existing !== null) {
                if ((int) $existing->on_hand_delta_milli !== $delta || $existing->reason !== $reason
                    || (int) $existing->actor_user_id !== $actor || $existing->kind !== $kind) {
                    throw ValidationException::withMessages(['request_key' => 'The key already identifies a different adjustment.']);
                }
                return;
            }

            if ($kind !== 'purchase_receipt') {
                $hasHeldBatchAllocations = DB::table(
                    'stock_batch_allocations as a'
                )
                    ->join(
                        'stock_batches as b',
                        'b.id',
                        '=',
                        'a.stock_batch_id'
                    )
                    ->where('b.stock_balance_id', $balanceId)
                    ->where('a.status', 'held')
                    ->exists();

                if ($hasHeldBatchAllocations) {
                    throw ValidationException::withMessages([
                        'stock' => 'Stock has active batch allocations.',
                    ]);
                }
            }

            if ($kind !== 'purchase_receipt') {
                $batches = DB::table('stock_batches')
                    ->where('stock_balance_id', $balanceId)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get(['id', 'quantity_milli']);

                if (!(new BatchPostingPolicy())->permitsAdjustment(
                    (int) $balance->on_hand_milli,
                    $delta,
                    (int) $batches->sum('quantity_milli'),
                    (int) $balance->reserved_milli,
                    $batches->isNotEmpty()
                )) {
                    throw ValidationException::withMessages([
                        'stock' => 'Adjustment requires batch-aware posting.',
                    ]);
                }
            }

            $this->record($balance, $delta, 0, $kind, operation: [
                'request_key' => $key, 'reason' => $reason, 'actor_user_id' => $actor,
            ]);
        }, 3);
    }

    public function hold(int $organization, int $balanceId, int $quantity, string $key, CarbonInterface $expiresAt): object
    {
        $this->validateRequest($quantity, $key);
        if ($quantity < 0) {
            throw ValidationException::withMessages(['quantity' => 'Reservation quantity must be positive.']);
        }
        $expiration = $expiresAt->copy()->utc()->toDateTimeString();

        return DB::transaction(function () use ($organization, $balanceId, $quantity, $key, $expiration) {
            $balance = $this->lock($organization, $balanceId);
            $reservations = DB::table('stock_reservations');
            $existing = (clone $reservations)->where('stock_balance_id', $balanceId)
                ->where('request_key', $key)->lockForUpdate()->first();
            if ($existing !== null) {
                if ((int) $existing->quantity_milli !== $quantity || $existing->expires_at !== $expiration) {
                    throw ValidationException::withMessages(['request_key' => 'The key already identifies a different reservation.']);
                }
                return $existing;
            }

            if ($expiration <= now()->utc()->toDateTimeString()) {
                throw ValidationException::withMessages(['expires_at' => 'Reservation expiry must be in the future.']);
            }

            $id = $reservations->insertGetId([
                'public_id' => (string) Str::ulid(),
                'stock_balance_id' => $balanceId,
                'request_key' => $key,
                'quantity_milli' => $quantity,
                'expires_at' => $expiration,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            app(BatchReservationService::class)->allocate(
                $balance,
                $id,
                $quantity
            );

            $this->record($balance, 0, $quantity, 'held', $id);

            return $reservations->find($id);
        }, 3);
    }

    public function consume(int $organization, int $balance, string $reservation): object
    {
        return $this->finish($organization, $balance, $reservation, 'consumed');
    }

    public function release(int $organization, int $balance, string $reservation): object
    {
        return $this->finish($organization, $balance, $reservation, 'released');
    }

    public function expire(int $organization, int $balance, string $reservation): object
    {
        return $this->finish($organization, $balance, $reservation, 'expired');
    }

    private function finish(int $organization, int $balanceId, string $publicId, string $status): object
    {
        return DB::transaction(function () use ($organization, $balanceId, $publicId, $status) {
            $balance = $this->lock($organization, $balanceId);
            $reservations = DB::table('stock_reservations');
            $reservation = (clone $reservations)->where('stock_balance_id', $balanceId)
                ->where('public_id', $publicId)->lockForUpdate()->first();
            abort_unless($reservation, 404);

            if ($reservation->status === $status || ($status === 'expired' && $reservation->status !== 'held')) {
                return $reservation;
            }

            $expired = $reservation->expires_at <= now()->utc()->toDateTimeString();
            if ($reservation->status !== 'held' || ($status === 'consumed' && $expired)
                || ($status === 'expired' && !$expired)) {
                throw ValidationException::withMessages(['reservation' => 'The reservation cannot make this transition.']);
            }

            $quantity = (int) $reservation->quantity_milli;

            app(BatchReservationService::class)->resolve(
                $balance,
                $reservation,
                $status
            );

            $this->record($balance, $status === 'consumed' ? -$quantity : 0, -$quantity, $status, $reservation->id);
            (clone $reservations)->where('id', $reservation->id)->update(['status' => $status, 'updated_at' => now()]);

            return $reservations->find($reservation->id);
        }, 3);
    }

    private function lock(int $organization, int $id): object
    {
        $balance = DB::table('stock_balances')->where('organization_id', $organization)
            ->where('id', $id)->lockForUpdate()->first();
        abort_unless($balance, 404);

        return $balance;
    }

    private function record(object $balance, int $onHandDelta, int $reservedDelta, string $kind, ?int $reservation = null, array $operation = []): void
    {
        $onHand = (int) $balance->on_hand_milli + $onHandDelta;
        $reserved = (int) $balance->reserved_milli + $reservedDelta;
        if (!(new InventoryIntegrityRules())->validBalance($onHand, $reserved)) {
            throw ValidationException::withMessages(['quantity' => 'The requested movement would exceed available stock or balance limits.']);
        }

        DB::table('stock_balances')->where('id', $balance->id)->update([
            'on_hand_milli' => $onHand, 'reserved_milli' => $reserved, 'updated_at' => now(),
        ]);
        DB::table('stock_movements')->insert([
            'stock_balance_id' => $balance->id,
            'stock_reservation_id' => $reservation,
            'kind' => $kind,
            'on_hand_delta_milli' => $onHandDelta,
            'reserved_delta_milli' => $reservedDelta,
            'created_at' => now(),
            ...$operation,
        ]);
    }

    private function validateRequest(int $quantity, string $key): void
    {
        if ($quantity === 0 || $quantity < -self::MAX_QUANTITY || $quantity > self::MAX_QUANTITY) {
            throw ValidationException::withMessages(['quantity' => 'Supply a nonzero quantity within the supported range.']);
        }
        if (!preg_match('/\A[a-z0-9][a-z0-9:_-]{0,79}\z/', $key)) {
            throw ValidationException::withMessages(['request_key' => 'Supply a valid lowercase request key.']);
        }
    }
}
