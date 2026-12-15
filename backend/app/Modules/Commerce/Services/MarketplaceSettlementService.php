<?php

namespace App\Modules\Commerce\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MarketplaceSettlementService
{
    public function __construct(private readonly SandboxPaymentGateway $gateway, private readonly MarketplaceJournalService $journal) {}

    public function record(string $shipmentId, int $actor): object
    {
        abort_unless($this->gateway->enabled(), 404);

        return DB::transaction(function () use ($shipmentId, $actor) {
            $reference = DB::table('marketplace_shipments')->where('public_id', $shipmentId)->first();
            abort_unless($reference, 404);
            $order = DB::table('marketplace_orders')->where('id', $reference->marketplace_order_id)->lockForUpdate()->first();
            $shipment = DB::table('marketplace_shipments')->where('id', $reference->id)->lockForUpdate()->first();
            $settlements = DB::table('marketplace_settlements')->where('marketplace_shipment_id', $shipment->id);
            $existing = (clone $settlements)->lockForUpdate()->first(['public_id']);
            if ($existing) {
                return $this->records()->where('s.public_id', $existing->public_id)->lockForUpdate()->first($this->columns());
            }
            if ($order->status !== 'paid' || $shipment->delivered_at === null || $shipment->commission_bps === null
                || $shipment->return_deadline === null || $shipment->return_deadline > now()->utc()->toDateTimeString()) {
                $this->reject('This shipment is not yet eligible for settlement under its recorded policy.');
            }

            $currency = DB::table('currencies')->where('id', $order->currency_id)->first(['code', 'decimal_places']);
            $captures = DB::table('marketplace_payment_attempts')->where('marketplace_order_id', $order->id)
                ->where('provider', 'sandbox')->where('status', 'captured')->lockForUpdate()->get();
            $lines = DB::table('marketplace_order_lines as line')
                ->join('seller_listings as listing', 'listing.id', '=', 'line.seller_listing_id')
                ->where('line.marketplace_order_id', $order->id)
                ->get(['line.id', 'line.unit_price_minor', 'line.quantity', 'listing.partner_activity_id'])->keyBy('id');
            $value = fn (object $line): int => (int) $line->unit_price_minor * (int) $line->quantity;
            $capture = $captures->first();
            $gross = $lines->where('partner_activity_id', $shipment->partner_activity_id)->sum($value);
            if ($gross < 1 || $captures->count() !== 1 || $capture->currency !== $currency->code
                || (int) $order->total_minor !== (int) $capture->amount_minor || (int) $order->total_minor !== $lines->sum($value)) {
                $this->reject('Order lines do not reconcile to a single sandbox capture.');
            }

            $returns = DB::table('marketplace_returns')->whereIn('marketplace_order_line_id', $lines->keys()->all())
                ->whereIn('status', ['requested', 'refunded'])->orderBy('id')->lockForUpdate()->get();
            $sellerRefund = 0;
            $orderRefund = 0;
            $refundedQuantities = [];
            foreach ($returns as $return) {
                $line = $lines[$return->marketplace_order_line_id];
                $owned = (int) $line->partner_activity_id === (int) $shipment->partner_activity_id;
                if ($return->status === 'requested') {
                    if ($owned) {
                        $this->reject('Resolve pending returns before settling this shipment.');
                    }
                    continue;
                }
                $amount = (int) $return->refund_minor;
                if ($amount < 1 || (int) $return->quantity < 1
                    || (int) $return->quantity > (int) $line->quantity
                    || (int) $return->payment_attempt_id !== (int) $capture->id || $return->currency !== $currency->code
                    || $amount !== (int) $line->unit_price_minor * (int) $return->quantity) {
                    $this->reject('A recorded refund does not reconcile to its original line and capture.');
                }
                $lineId = (int) $line->id;

                $refundedQuantities[$lineId] =
                    ($refundedQuantities[$lineId] ?? 0)
                    + (int) $return->quantity;

                if ($refundedQuantities[$lineId] > (int) $line->quantity) {
                    $this->reject('Recorded refund quantities exceed the original order line.');
                }

                if ($amount > (int) $capture->amount_minor - $orderRefund) {
                    $this->reject('Recorded refunds exceed the captured amount.');
                }

                $orderRefund += $amount;
                $sellerRefund += $owned ? $amount : 0;
            }
            if ($sellerRefund > $gross || $orderRefund > (int) $capture->amount_minor) {
                $this->reject('Recorded refunds exceed the captured amount.');
            }
            $amounts = (new MarketplaceSettlementCalculator())->calculate(
                $gross,
                $sellerRefund,
                (int) $shipment->commission_bps
            );
            $publicId = (string) Str::ulid();
            $id = DB::table('marketplace_settlements')->insertGetId([
                'public_id' => $publicId, 'marketplace_shipment_id' => $shipment->id,
                'payment_attempt_id' => $capture->id, 'recorded_by' => $actor,
                'currency' => $currency->code, 'currency_decimals' => $currency->decimal_places,
                'commission_bps' => $shipment->commission_bps, 'gross_minor' => $gross,
                'refund_minor' => $amounts['refund_minor'],
                'commission_minor' => $amounts['commission_minor'],
                'net_minor' => $amounts['net_minor'],
                'recorded_at' => now()->utc(),
            ]);
            $this->journal->postSource('settlement', $id);

            return $this->records()->where('s.public_id', $publicId)->first($this->columns());
        }, 3);
    }

    public function sellerSettlements(int $seller): array
    {
        $page = $this->records()->where('shipment.partner_activity_id', $seller)
            ->orderByDesc('s.id')->paginate(20, $this->columns());

        return ['items' => $page->items(), 'meta' => [
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(),
        ]];
    }

    public function queue(): array
    {
        $page = DB::table('marketplace_shipments as shipment')
            ->join('marketplace_orders as o', 'o.id', '=', 'shipment.marketplace_order_id')
            ->leftJoin('marketplace_settlements as s', 's.marketplace_shipment_id', '=', 'shipment.id')
            ->where('o.status', 'paid')->whereNotNull('shipment.return_deadline')
            ->where('shipment.return_deadline', '<=', now()->utc()->toDateTimeString())
            ->orderByDesc('shipment.id')->paginate(20, [
                'shipment.public_id as shipment_public_id', 'o.public_id as order_public_id',
                'shipment.return_deadline', 's.public_id', 's.currency', 's.currency_decimals',
                's.gross_minor', 's.refund_minor', 's.commission_minor', 's.net_minor', 's.recorded_at',
            ]);

        return ['items' => $page->items(), 'meta' => [
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(),
        ]];
    }

    private function records(): Builder
    {
        return DB::table('marketplace_settlements as s')
            ->join('marketplace_shipments as shipment', 'shipment.id', '=', 's.marketplace_shipment_id')
            ->join('marketplace_orders as o', 'o.id', '=', 'shipment.marketplace_order_id');
    }

    private function columns(): array
    {
        return [
            's.public_id', 'shipment.public_id as shipment_public_id', 'o.public_id as order_public_id',
            's.currency', 's.currency_decimals', 's.commission_bps', 's.gross_minor',
            's.refund_minor', 's.commission_minor', 's.net_minor', 's.recorded_at',
        ];
    }

    private function reject(string $reason): never
    {
        throw ValidationException::withMessages(['settlement' => $reason]);
    }
}
