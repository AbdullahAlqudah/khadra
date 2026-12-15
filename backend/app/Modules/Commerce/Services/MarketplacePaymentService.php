<?php

namespace App\Modules\Commerce\Services;

use App\Modules\Inventory\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MarketplacePaymentService
{
    public function __construct(private readonly StockService $stock, private readonly MarketplaceJournalService $journal) {}

    public function start(int $customer, string $publicId): object
    {
        app(\App\Modules\Commerce\Payments\PaymentGatewayRegistry::class)
            ->assertEnabled('sandbox');
        return DB::transaction(function () use ($customer, $publicId) {
            $order = DB::table('marketplace_orders')->where('customer_id', $customer)
                ->where('public_id', $publicId)->lockForUpdate()->first();
            abort_unless($order, 404);
            $this->assertPayable($order);
            $activeTransfer = DB::table('payment_transfer_records')
                ->where('marketplace_order_id', $order->id)
                ->whereIn('status', [
                    'submitted',
                    'under_review',
                    'statement_matched',
                    'reconciled',
                ])
                ->lockForUpdate()
                ->first();

            if ($activeTransfer) {
                throw ValidationException::withMessages([
                    'payment' => 'A transfer already requires reconciliation.',
                ]);
            }

            $attempts = DB::table('marketplace_payment_attempts');
            $pending = (clone $attempts)->where('marketplace_order_id', $order->id)
                ->where('provider', 'sandbox')->where('status', 'pending')->lockForUpdate()->first();
            if ($pending) {
                return $pending;
            }
            $conflictingAttempt = (clone $attempts)
                ->where('marketplace_order_id', $order->id)
                ->whereIn('status', ['pending', 'captured'])
                ->lockForUpdate()
                ->first();

            if ($conflictingAttempt) {
                throw ValidationException::withMessages([
                    'payment' => 'Another payment attempt already exists.',
                ]);
            }

            $currency = DB::table('currencies')->where('id', $order->currency_id)->value('code');
            $id = $attempts->insertGetId([
                'public_id' => (string) Str::ulid(), 'marketplace_order_id' => $order->id, 'provider' => 'sandbox',
                'amount_minor' => $order->total_minor, 'currency' => $currency,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            return $attempts->find($id);
        }, 3);
    }

    public function simulate(int $customer, string $order, string $attempt, string $outcome): void
    {
        app(\App\Modules\Commerce\Payments\PaymentGatewayRegistry::class)
            ->assertEnabled('sandbox');
        $payment = DB::table('marketplace_payment_attempts as p')
            ->join('marketplace_orders as o', 'o.id', '=', 'p.marketplace_order_id')
            ->where('p.provider', 'sandbox')->where('p.public_id', $attempt)->where('o.public_id', $order)->where('o.customer_id', $customer)
            ->first(['p.public_id', 'p.amount_minor', 'p.currency']);
        abort_unless($payment, 404);
        $event = [
            'event_id' => 'simulation:'.strtolower($payment->public_id).':'.$outcome,
            'attempt' => $payment->public_id, 'amount_minor' => (int) $payment->amount_minor,
            'currency' => $payment->currency, 'outcome' => $outcome,
        ];
        $this->record($event, hash('sha256', json_encode($event, JSON_THROW_ON_ERROR)));
    }

    public function record(array $event, string $digest): void
    {
        app(\App\Modules\Commerce\Payments\PaymentGatewayRegistry::class)
            ->assertEnabled('sandbox');
        DB::transaction(function () use ($event, $digest) {
            $attempts = DB::table('marketplace_payment_attempts');
            $reference = (clone $attempts)->where('provider', 'sandbox')->where('public_id', $event['attempt'])->first();
            abort_unless($reference, 404);
            $order = DB::table('marketplace_orders')->where('id', $reference->marketplace_order_id)->lockForUpdate()->first();
            $attempt = (clone $attempts)->where('id', $reference->id)->lockForUpdate()->first();
            if ((int) $attempt->amount_minor !== (int) $event['amount_minor'] || $attempt->currency !== $event['currency']) {
                throw ValidationException::withMessages(['payment' => 'The confirmed amount or currency does not match the attempt.']);
            }

            $events = DB::table('marketplace_payment_events');
            $identity = ['provider' => 'sandbox', 'provider_event_id' => $event['event_id']];
            $events->upsert([[
                ...$identity, 'payment_attempt_id' => $attempt->id, 'payload_digest' => $digest,
                'outcome' => $event['outcome'], 'received_at' => now(),
            ]], ['provider', 'provider_event_id'], ['provider']);
            $stored = (clone $events)->where($identity)->lockForUpdate()->first();
            if ((int) $stored->payment_attempt_id !== (int) $attempt->id || !hash_equals($stored->payload_digest, $digest)) {
                throw ValidationException::withMessages(['event' => 'The event ID was already recorded with a different payload.']);
            }
            if ($attempt->status === $event['outcome']) {
                return;
            }
            if ($attempt->status !== 'pending') {
                throw ValidationException::withMessages(['payment' => 'This payment attempt is already final.']);
            }
            $this->assertPayable($order);
            $captured = $event['outcome'] === 'captured';
            if ($captured) {
                $currency = DB::table('currencies')
                    ->where('id', $order->currency_id)
                    ->value('code');

                if (!(new \App\Modules\Commerce\Payments\PaymentAmountPolicy())->matches(
                    (int) $order->total_minor,
                    (string) $currency,
                    (int) $attempt->amount_minor,
                    $attempt->currency
                )) {
                    throw ValidationException::withMessages([
                        'payment' => 'Payment no longer matches the order.',
                    ]);
                }

                $conflict = (clone $attempts)
                    ->where('marketplace_order_id', $order->id)
                    ->where('id', '!=', $attempt->id)
                    ->whereIn('status', ['pending', 'captured'])
                    ->lockForUpdate()
                    ->first();

                if ($conflict) {
                    throw ValidationException::withMessages([
                        'payment' => 'Conflicting payment attempt.',
                    ]);
                }

                $transfer = DB::table('payment_transfer_records')
                    ->where('marketplace_order_id', $order->id)
                    ->whereIn('status', [
                        'submitted',
                        'under_review',
                        'statement_matched',
                        'reconciled',
                    ])
                    ->lockForUpdate()
                    ->first();

                if ($transfer) {
                    throw ValidationException::withMessages([
                        'payment' => 'Transfer reconciliation is required.',
                    ]);
                }

                $this->consumeReservations($order->id);
                DB::table('marketplace_orders')->where('id', $order->id)->update(['status' => 'paid', 'updated_at' => now()]);
            }
            (clone $attempts)->where('id', $attempt->id)->update([
                'status' => $event['outcome'], 'captured_at' => $captured ? now() : null, 'updated_at' => now(),
            ]);
            if ($captured) {
                $this->journal->postSource('capture', $attempt->id);
            }
        }, 3);
    }

    private function assertPayable(object $order): void
    {
        if ($order->status !== 'pending_payment' || $order->expires_at <= now()->utc()->toDateTimeString()) {
            throw ValidationException::withMessages(['order' => 'This order has no active payment window.']);
        }
    }

    private function consumeReservations(int $order): void
    {
        $reservations = DB::table('marketplace_order_lines as line')
            ->join('stock_reservations as r', 'r.id', '=', 'line.stock_reservation_id')
            ->join('stock_balances as b', 'b.id', '=', 'r.stock_balance_id')
            ->where('line.marketplace_order_id', $order)->orderBy('b.id')->orderBy('r.id')
            ->get(['r.public_id', 'b.id as balance_id', 'b.organization_id']);
        if ($reservations->isEmpty()) {
            throw ValidationException::withMessages(['order' => 'This order has no stock reservations.']);
        }
        foreach ($reservations as $reservation) {
            $this->stock->consume($reservation->organization_id, $reservation->balance_id, $reservation->public_id);
        }
    }
}
