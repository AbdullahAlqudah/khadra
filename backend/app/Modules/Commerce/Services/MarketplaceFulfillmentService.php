<?php

namespace App\Modules\Commerce\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MarketplaceFulfillmentService
{
    public function __construct(private readonly SandboxSettlementPolicy $settlementPolicy) {}

    public function shippingDestination(int $customer, string $publicId, array $destination): void
    {
        DB::transaction(function () use ($customer, $publicId, $destination) {
            $order = $this->customerOrder($customer, $publicId)->lockForUpdate()->first();
            abort_unless($order, 404);
            if ($order->status !== 'paid' || DB::table('marketplace_shipments')->where('marketplace_order_id', $order->id)->exists()) {
                throw ValidationException::withMessages(['destination' => 'Destination can only be changed before shipment of a paid order.']);
            }
            DB::table('marketplace_orders')->where('id', $order->id)->update([
                'delivery_destination' => Crypt::encryptString(json_encode($destination, JSON_THROW_ON_ERROR)),
                'updated_at' => now(),
            ]);
        }, 3);
    }

    public function customerShipping(int $customer, string $publicId): array
    {
        $order = $this->customerOrder($customer, $publicId)->first();
        abort_unless($order, 404);
        $shipments = DB::table('marketplace_shipments as s')
            ->join('partner_activities as a', 'a.id', '=', 's.partner_activity_id')
            ->join('partners as p', 'p.id', '=', 'a.partner_id')
            ->join('organizations as org', 'org.id', '=', 'p.organization_id')
            ->where('s.marketplace_order_id', $order->id)->orderBy('s.id')->get([
                's.public_id', 's.carrier', 's.tracking_code', 's.dispatched_at', 's.delivered_at', 's.return_deadline',
                DB::raw('COALESCE(org.commercial_name, org.legal_name) AS seller_name'),
            ]);

        $sellerCount = DB::table('marketplace_order_lines as line')
            ->join('seller_listings as l', 'l.id', '=', 'line.seller_listing_id')
            ->where('line.marketplace_order_id', $order->id)
            ->distinct()->count('l.partner_activity_id');

        return [
            'destination_saved' => $order->delivery_destination !== null,
            'shipments' => $shipments,
            'seller_count' => $sellerCount,
            'awaiting_dispatch' => max(0, $sellerCount - $shipments->count()),
            'awaiting_receipt' => $shipments->whereNull('delivered_at')->count(),
            'received' => $shipments->whereNotNull('delivered_at')->count(),
        ];
    }

    public function sellerQueue(int $seller, ?string $status = null): array
    {
        $orders = DB::table('marketplace_orders as o')
            ->where('o.status', 'paid')->whereNotNull('o.delivery_destination')
            ->whereExists($this->sellerLines($seller)->selectRaw('1')->whereColumn('line.marketplace_order_id', 'o.id'))
            ->leftJoin('marketplace_shipments as s', fn ($join) => $join->on('s.marketplace_order_id', '=', 'o.id')
                ->where('s.partner_activity_id', $seller))
            ->when($status === 'awaiting_dispatch', fn ($query) => $query->whereNull('s.id'))
            ->when($status === 'dispatched', fn ($query) => $query->whereNotNull('s.dispatched_at')->whereNull('s.delivered_at'))
            ->when($status === 'delivered', fn ($query) => $query->whereNotNull('s.delivered_at'))
            ->orderByDesc('o.id')->paginate(20, ['o.public_id as order_public_id', 'o.created_at', 's.dispatched_at', 's.delivered_at']);

        return ['items' => $orders->items(), 'meta' => [
            'current_page' => $orders->currentPage(), 'last_page' => $orders->lastPage(), 'total' => $orders->total(),
        ]];
    }

    public function sellerShipping(int $seller, string $publicId): array
    {
        $order = DB::table('marketplace_orders')->where('status', 'paid')->where('public_id', $publicId)
            ->whereNotNull('delivery_destination')->first();
        abort_unless($order, 404);
        $lines = $this->sellerLines($seller)->where('line.marketplace_order_id', $order->id)
            ->orderBy('line.id')->get(['line.sku', 'line.name_ar', 'line.name_en', 'line.quantity']);
        abort_if($lines->isEmpty(), 404);

        return [
            'lines' => $lines,
            'destination' => json_decode(Crypt::decryptString($order->delivery_destination), true, flags: JSON_THROW_ON_ERROR),
            'shipment' => DB::table('marketplace_shipments')->where('marketplace_order_id', $order->id)
                ->where('partner_activity_id', $seller)->first(['public_id', 'carrier', 'tracking_code', 'dispatched_at', 'delivered_at', 'return_deadline']),
        ];
    }

    public function dispatch(int $seller, string $publicId, array $tracking, int $actor): array
    {
        return DB::transaction(function () use ($seller, $publicId, $tracking, $actor) {
            $order = DB::table('marketplace_orders')->where('status', 'paid')->where('public_id', $publicId)
                ->whereNotNull('delivery_destination')->lockForUpdate()->first();
            abort_unless($order && $this->sellerLines($seller)->where('line.marketplace_order_id', $order->id)->exists(), 404);
            $shipments = DB::table('marketplace_shipments');
            $identity = ['marketplace_order_id' => $order->id, 'partner_activity_id' => $seller];
            $existing = (clone $shipments)->where($identity)->first();
            if ($existing && ($existing->carrier !== $tracking['carrier'] || $existing->tracking_code !== $tracking['tracking_code'])) {
                throw ValidationException::withMessages(['shipment' => 'The order has already been dispatched by this seller.']);
            }
            if (!$existing) {
                $shipments->insert([
                    ...$identity, ...$tracking, 'public_id' => (string) Str::ulid(),
                    'dispatched_by' => $actor, 'dispatched_at' => now(),
                ]);
            }

            return $this->sellerShipping($seller, $publicId);
        }, 3);
    }

    public function receive(int $customer, string $orderPublicId, string $shipmentPublicId, int $actor): array
    {
        return DB::transaction(function () use ($customer, $orderPublicId, $shipmentPublicId, $actor) {
            $order = $this->customerOrder($customer, $orderPublicId)->where('status', 'paid')->lockForUpdate()->first();
            abort_unless($order, 404);
            $shipment = DB::table('marketplace_shipments')->where('marketplace_order_id', $order->id)
                ->where('public_id', $shipmentPublicId);
            $current = (clone $shipment)->lockForUpdate()->first();
            abort_unless($current, 404);
            if ($current->delivered_at === null) {
                $received = now()->utc();
                $shipment->update([
                    'delivered_at' => $received, 'received_by' => $actor,
                    ...$this->settlementPolicy->receiptSnapshot($received, (int) $current->partner_activity_id),
                ]);
            }

            return $this->customerShipping($customer, $orderPublicId);
        }, 3);
    }

    private function customerOrder(int $customer, string $publicId): Builder
    {
        return DB::table('marketplace_orders')->where('customer_id', $customer)->where('public_id', $publicId);
    }

    private function sellerLines(int $seller): Builder
    {
        return DB::table('marketplace_order_lines as line')
            ->join('seller_listings as listing', 'listing.id', '=', 'line.seller_listing_id')
            ->where('listing.partner_activity_id', $seller);
    }
}
