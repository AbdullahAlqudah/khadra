<?php

namespace App\Modules\Commerce\Services;

use App\Modules\Inventory\Services\StockService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MarketplaceReturnService
{
    public function __construct(
        private readonly StockService $stock,
        private readonly SandboxPaymentGateway $gateway,
        private readonly MarketplaceJournalService $journal
    ) {}

    public function requestReturn(int $customer, string $orderId, int $lineId, int $actor, array $data): object
    {
        return DB::transaction(function () use ($customer, $orderId, $lineId, $actor, $data) {
            $order = DB::table('marketplace_orders')->where('customer_id', $customer)
                ->where('public_id', $orderId)->where('status', 'paid')->lockForUpdate()->first();
            abort_unless($order, 404);
            $line = DB::table('marketplace_order_lines as line')
                ->join('seller_listings as listing', 'listing.id', '=', 'line.seller_listing_id')
                ->where('line.marketplace_order_id', $order->id)->where('line.id', $lineId)
                ->first(['line.quantity', 'listing.partner_activity_id']);
            abort_unless($line, 404);
            $returns = DB::table('marketplace_returns')->where('marketplace_order_line_id', $lineId);
            $existing = (clone $returns)->where('request_key', $data['request_key'])->first();
            if ($existing) {
                if ((int) $existing->quantity !== (int) $data['quantity'] || $existing->reason !== $data['reason']) {
                    throw ValidationException::withMessages(['request_key' => 'The key already identifies a different return request.']);
                }
                return $this->present((clone $returns)->where('id', $existing->id));
            }
            $shipment = DB::table('marketplace_shipments')->where('marketplace_order_id', $order->id)
                ->where('partner_activity_id', $line->partner_activity_id)->whereNotNull('delivered_at')->first();
            if ($shipment && DB::table('marketplace_settlements')->where('marketplace_shipment_id', $shipment->id)->exists()) {
                throw ValidationException::withMessages(['return' => 'This shipment has already been settled. Contact support for assistance.']);
            }
            if ($shipment?->return_deadline !== null && $shipment->return_deadline <= now()->utc()->toDateTimeString()) {
                throw ValidationException::withMessages(['return' => 'The return window for this shipment has closed.']);
            }
            if (!$shipment || (int) $returns->whereIn('status', ['requested', 'refunded'])->sum('quantity') + $data['quantity'] > $line->quantity) {
                throw ValidationException::withMessages(['quantity' => 'The requested quantity exceeds the delivered quantity eligible for return.']);
            }
            $id = DB::table('marketplace_returns')->insertGetId([
                ...$data, 'marketplace_order_line_id' => $lineId, 'requested_by' => $actor,
                'public_id' => (string) Str::ulid(), 'created_at' => now(), 'updated_at' => now(),
            ]);

            return $this->present(DB::table('marketplace_returns')->where('id', $id));
        }, 3);
    }

    public function customerReturns(int $customer, string $orderId): array
    {
        return $this->records()->where('o.customer_id', $customer)->where('o.public_id', $orderId)
            ->orderBy('r.id')->get($this->columns())->all();
    }

    public function sellerReturns(int $seller, ?string $status = null): array
    {
        $page = $this->records()->where('l.partner_activity_id', $seller)
            ->when($status !== null, fn ($query) => $query->where('r.status', $status))
            ->orderByDesc('r.id')
            ->paginate(20, $this->columns());

        return ['items' => $page->items(), 'meta' => [
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(),
        ]];
    }

    public function decide(int $seller, string $publicId, int $actor, array $data): object
    {
        return DB::transaction(function () use ($seller, $publicId, $actor, $data) {
            $target = $this->records()->where('l.partner_activity_id', $seller)->where('r.public_id', $publicId)
                ->first(['r.id', 'o.id as order_id', 'line.unit_price_minor', 'l.stock_balance_id']);
            abort_unless($target, 404);
            $order = DB::table('marketplace_orders')->where('id', $target->order_id)->lockForUpdate()->first();
            $return = DB::table('marketplace_returns')->where('id', $target->id);
            $current = (clone $return)->lockForUpdate()->first();
            $refund = $data['decision'] === 'refund';
            $status = $refund ? 'refunded' : 'rejected';
            if ($current->status === $status && (bool) $current->restocked === $data['restock']
                && $current->decision_note === $data['decision_note']) {
                return $this->present($return);
            }
            if ($current->status !== 'requested' || $order->status !== 'paid') {
                throw ValidationException::withMessages(['return' => 'This return request cannot be decided.']);
            }
            if ($refund && DB::table('marketplace_settlements as st')
                ->join('marketplace_shipments as s', 's.id', '=', 'st.marketplace_shipment_id')
                ->where('s.marketplace_order_id', $order->id)
                ->where('s.partner_activity_id', $seller)->exists()) {
                throw ValidationException::withMessages(['return' => 'A settled shipment cannot create a new refund. Contact support.']);
            }
            $settlement = $refund ? $this->refund($order, $current, $target, $actor, $data['restock']) : [];
            $return->update([
                ...$settlement, 'status' => $status, 'decided_by' => $actor,
                'decision_note' => $data['decision_note'], 'decided_at' => now(), 'updated_at' => now(),
            ]);
            if ($refund) {
                $this->journal->postSource('refund', $current->id);
            }

            return $this->present($return);
        }, 3);
    }

    private function refund(object $order, object $return, object $line, int $actor, bool $restock): array
    {
        abort_unless($this->gateway->enabled(), 404);
        $payment = DB::table('marketplace_payment_attempts')->where('marketplace_order_id', $order->id)
            ->where('provider', 'sandbox')->where('status', 'captured')->lockForUpdate()->first();
        $amount = (int) $line->unit_price_minor * (int) $return->quantity;
        $alreadyRefunded = $payment
            ? (int) DB::table('marketplace_returns')
                ->where('payment_attempt_id', $payment->id)
                ->lockForUpdate()
                ->get(['refund_minor'])
                ->sum('refund_minor')
            : 0;

        if (!$payment || !app(CommerceIntegrityRules::class)->refundAllowed(
            (int) $payment->amount_minor,
            $alreadyRefunded,
            $amount
        )) {
            throw ValidationException::withMessages(['refund' => 'The amount exceeds the available captured payment.']);
        }
        if ($restock) {
            $organization = DB::table('stock_balances')->where('id', $line->stock_balance_id)->value('organization_id');
            $this->stock->adjust(
                $organization, $line->stock_balance_id, (int) $return->quantity * 1000,
                'return:'.strtolower($return->public_id), 'Inspected marketplace return', $actor
            );
        }

        return ['payment_attempt_id' => $payment->id, 'refund_minor' => $amount, 'currency' => $payment->currency, 'restocked' => $restock];
    }

    private function records(): Builder
    {
        return DB::table('marketplace_returns as r')
            ->join('marketplace_order_lines as line', 'line.id', '=', 'r.marketplace_order_line_id')
            ->join('seller_listings as l', 'l.id', '=', 'line.seller_listing_id')
            ->join('marketplace_orders as o', 'o.id', '=', 'line.marketplace_order_id');
    }

    private function columns(): array
    {
        return [
            'r.public_id', 'r.marketplace_order_line_id as line_id', 'r.quantity', 'r.reason', 'r.status',
            'r.decision_note', 'r.refund_minor', 'r.currency', 'r.restocked', 'r.decided_at', 'r.created_at',
            'o.public_id as order_public_id', 'line.name_ar', 'line.name_en',
        ];
    }

    private function present(Builder $query): object
    {
        return $query->lockForUpdate()->first([
            'public_id', 'marketplace_order_line_id as line_id', 'quantity', 'reason', 'status',
            'decision_note', 'refund_minor', 'currency', 'restocked', 'decided_at',
        ]);
    }
}
