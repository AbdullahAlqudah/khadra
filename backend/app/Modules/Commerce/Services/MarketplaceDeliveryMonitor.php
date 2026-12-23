<?php

namespace App\Modules\Commerce\Services;

use Illuminate\Support\Facades\DB;

final class MarketplaceDeliveryMonitor
{
    public function inspect(): array
    {
        $pending = DB::table('marketplace_order_lines as l')
            ->join('marketplace_orders as o', 'o.id', '=', 'l.marketplace_order_id')
            ->join('seller_listings as listing', 'listing.id', '=', 'l.seller_listing_id')
            ->leftJoin('marketplace_shipments as s', function ($join) {
                $join->on('s.marketplace_order_id', '=', 'o.id')
                    ->on('s.partner_activity_id', '=', 'listing.partner_activity_id');
            })
            ->where('o.status', 'paid')->whereNotNull('o.delivery_destination')
            ->whereNull('s.id')
            ->select('o.id', 'listing.partner_activity_id')->distinct();
        $awaiting = DB::table('marketplace_shipments as s')
            ->join('marketplace_orders as o', 'o.id', '=', 's.marketplace_order_id')
            ->where('o.status', 'paid')->whereNull('s.delivered_at');
        $returns = DB::table('marketplace_returns')->where('status', 'requested');
        $fleet = DB::table('logistics_deliveries');

        return [
            'paid_without_destination' => DB::table('marketplace_orders')
                ->where('status', 'paid')->whereNull('delivery_destination')->count(),
            'seller_dispatch_pending' => DB::query()->fromSub($pending, 'pending')->count(),
            'awaiting_customer_receipt' => (clone $awaiting)->count(),
            'oldest_unconfirmed_dispatch' => (clone $awaiting)->min('s.dispatched_at'),
            'open_returns' => (clone $returns)->count(),
            'oldest_open_return' => (clone $returns)->min('created_at'),
            'fleet_scheduled' => (clone $fleet)->where('status', 'scheduled')->count(),
            'fleet_in_transit' => (clone $fleet)->where('status', 'in_transit')->count(),
            'fleet_past_scheduled_time' => (clone $fleet)->where('status', 'scheduled')
                ->where('scheduled_at', '<', now())->count(),
        ];
    }
}
