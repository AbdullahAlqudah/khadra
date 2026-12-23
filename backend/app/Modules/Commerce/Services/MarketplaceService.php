<?php

namespace App\Modules\Commerce\Services;

use App\Modules\Inventory\Services\StockService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MarketplaceService
{
    public function __construct(private readonly StockService $stock) {}

    public function activeOffers(): Builder
    {
        return DB::table('seller_listings as l')
            ->join('partner_activities as pa', 'pa.id', '=', 'l.partner_activity_id')
            ->join('activities as a', 'a.id', '=', 'pa.activity_id')
            ->join('partners as p', 'p.id', '=', 'pa.partner_id')
            ->join('organizations as o', 'o.id', '=', 'p.organization_id')
            ->join('stock_balances as b', 'b.id', '=', 'l.stock_balance_id')
            ->join('warehouses as w', 'w.id', '=', 'b.warehouse_id')
            ->join('inventory_items as i', 'i.id', '=', 'b.inventory_item_id')
            ->join('product_variants as v', 'v.id', '=', 'i.product_variant_id')
            ->join('products as product', 'product.id', '=', 'v.product_id')
            ->join('product_categories as c', 'c.id', '=', 'product.product_category_id')
            ->join('units as u', 'u.id', '=', 'v.unit_id')
            ->join('currencies as money', 'money.id', '=', 'l.currency_id')
            ->whereColumn('b.organization_id', 'o.id')
            ->where('p.partner_type', 'organization')->where('p.status', 'active')->where('p.verification_status', 'verified')
            ->where('o.status', 'active')->where('o.verification_status', 'verified')->whereNull('o.deleted_at')
            ->where('a.code', 'marketplace_seller')->where('a.is_active', true)
            ->where('pa.status', 'active')->where('pa.approval_status', 'approved')->where('pa.verification_status', 'verified')
            ->whereNull('pa.suspended_at')
            ->where(fn (Builder $query) => $query->whereNull('pa.license_expires_at')->orWhere('pa.license_expires_at', '>', now()))
            ->where('product.status', 'published')->where('c.is_active', true)->where('v.is_active', true)
            ->where('u.is_active', true)->where('w.is_active', true)->where('i.is_active', true)
            ->where('money.is_active', true)->where('l.is_active', true);
    }

    public function cart(int $customer): array
    {
        return DB::table('marketplace_cart_lines as line')
            ->join('seller_listings as l', 'l.id', '=', 'line.seller_listing_id')
            ->join('stock_balances as b', 'b.id', '=', 'l.stock_balance_id')
            ->join('inventory_items as i', 'i.id', '=', 'b.inventory_item_id')
            ->join('product_variants as v', 'v.id', '=', 'i.product_variant_id')
            ->join('currencies as money', 'money.id', '=', 'line.currency_id')
            ->where('line.customer_id', $customer)->orderBy('line.id')
            ->get([
                'l.public_id as listing_public_id', 'v.name_ar', 'v.name_en', 'v.sku', 'line.quantity',
                'line.unit_price_minor', 'money.code as currency', 'money.decimal_places',
            ])->all();
    }

    public function setQuantity(int $customer, string $publicId, int $quantity): array
    {
        return DB::transaction(function () use ($customer, $publicId, $quantity) {
            DB::table('customers')->where('id', $customer)->lockForUpdate()->first();
            $listingId = DB::table('seller_listings')->where('public_id', $publicId)->value('id');
            abort_unless($listingId !== null, 404);
            $identity = ['customer_id' => $customer, 'seller_listing_id' => $listingId];
            $lines = DB::table('marketplace_cart_lines');

            if ($quantity === 0) {
                $lines->where($identity)->delete();
                return $this->cart($customer);
            }

            $offer = $this->activeOffers()->where('l.id', $listingId)->first(['l.currency_id', 'l.unit_price_minor']);
            if ($offer === null) {
                throw ValidationException::withMessages(['listing' => 'This listing is no longer available.']);
            }
            if (!$lines->where($identity)->exists()
                && DB::table('marketplace_cart_lines')->where('customer_id', $customer)->count() >= 50) {
                throw ValidationException::withMessages(['cart' => 'The cart can hold at most 50 different listings.']);
            }
            DB::table('marketplace_cart_lines')->upsert([[
                ...$identity, 'currency_id' => $offer->currency_id, 'unit_price_minor' => $offer->unit_price_minor,
                'quantity' => $quantity, 'created_at' => now(), 'updated_at' => now(),
            ]], ['customer_id', 'seller_listing_id'], ['currency_id', 'unit_price_minor', 'quantity', 'updated_at']);

            return $this->cart($customer);
        }, 3);
    }

    public function checkout(int $customer, int $actor, string $key): array
    {
        return DB::transaction(function () use ($customer, $actor, $key) {
            DB::table('customers')->where('id', $customer)->lockForUpdate()->first();
            $existing = DB::table('marketplace_orders')->where('customer_id', $customer)
                ->where('request_key', $key)->lockForUpdate()->first();
            if ($existing !== null) {
                return $this->order($customer, $existing->public_id);
            }

            $lines = DB::table('marketplace_cart_lines')->where('customer_id', $customer)->orderBy('seller_listing_id')
                ->lockForUpdate()->get();
            if ($lines->isEmpty() || $lines->pluck('currency_id')->unique()->count() !== 1) {
                throw ValidationException::withMessages(['cart' => 'Checkout requires a nonempty cart in one currency.']);
            }
            $ids = $lines->pluck('seller_listing_id')->all();
            DB::table('seller_listings')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get(['id']);
            $offers = $this->activeOffers()->whereIn('l.id', $ids)->get([
                'l.id', 'l.currency_id', 'l.unit_price_minor', 'b.id as balance_id', 'b.organization_id',
                'v.sku', 'v.name_ar', 'v.name_en',
            ])->keyBy('id');
            $total = 0;
            foreach ($lines as $line) {
                $offer = $offers->get($line->seller_listing_id);
                if ($offer === null || (int) $offer->currency_id !== (int) $line->currency_id
                    || (int) $offer->unit_price_minor !== (int) $line->unit_price_minor) {
                    throw ValidationException::withMessages(['cart' => 'A listing changed. Review the cart and confirm its current price.']);
                }
                $total += (int) $line->unit_price_minor * (int) $line->quantity;
            }
            $expiry = now()->utc()->addMinutes(15);
            $publicId = (string) Str::ulid();
            $orderId = DB::table('marketplace_orders')->insertGetId([
                'public_id' => $publicId, 'customer_id' => $customer, 'placed_by_user_id' => $actor,
                'currency_id' => $lines->first()->currency_id, 'request_key' => $key,
                'total_minor' => $total, 'expires_at' => $expiry, 'created_at' => now(), 'updated_at' => now(),
            ]);

            foreach ($lines->sortBy(fn (object $line) => $offers[$line->seller_listing_id]->balance_id) as $line) {
                $offer = $offers[$line->seller_listing_id];
                $reservation = $this->stock->hold(
                    $offer->organization_id, $offer->balance_id, (int) $line->quantity * 1000,
                    'order:'.strtolower($publicId).':'.$line->seller_listing_id, $expiry
                );
                DB::table('marketplace_order_lines')->insert([
                    'marketplace_order_id' => $orderId, 'seller_listing_id' => $offer->id,
                    'stock_reservation_id' => $reservation->id, 'sku' => $offer->sku,
                    'name_ar' => $offer->name_ar, 'name_en' => $offer->name_en,
                    'unit_price_minor' => $line->unit_price_minor, 'quantity' => $line->quantity,
                ]);
            }
            DB::table('marketplace_cart_lines')->where('customer_id', $customer)->delete();

            return $this->order($customer, $publicId);
        }, 3);
    }

    public function order(int $customer, string $publicId): array
    {
        $order = DB::table('marketplace_orders as o')->join('currencies as money', 'money.id', '=', 'o.currency_id')
            ->where('o.customer_id', $customer)->where('o.public_id', $publicId)
            ->first(['o.id', 'o.public_id', 'o.status', 'o.total_minor', 'o.expires_at', 'money.code as currency', 'money.decimal_places']);
        abort_unless($order, 404);
        $lines = DB::table('marketplace_order_lines as line')
            ->join('seller_listings as listing', 'listing.id', '=', 'line.seller_listing_id')
            ->where('line.marketplace_order_id', $order->id)->orderBy('line.id')
            ->select(['line.id as line_id', 'line.sku', 'line.name_ar', 'line.name_en', 'line.unit_price_minor', 'line.quantity'])
            ->selectRaw('EXISTS (SELECT 1 FROM marketplace_shipments s WHERE s.marketplace_order_id = line.marketplace_order_id
                AND s.partner_activity_id = listing.partner_activity_id AND s.delivered_at IS NOT NULL
                AND (s.return_deadline IS NULL OR s.return_deadline > ?)
                AND NOT EXISTS (SELECT 1 FROM marketplace_settlements st WHERE st.marketplace_shipment_id = s.id)) AS return_eligible', [now()->utc()->toDateTimeString()])
            ->get();
        unset($order->id);
        return ['order' => $this->presentOrder($order), 'lines' => $lines];
    }

    public function orders(int $customer): array
    {
        $orders = DB::table('marketplace_orders as o')->join('currencies as money', 'money.id', '=', 'o.currency_id')
            ->where('o.customer_id', $customer)->orderByDesc('o.id')->paginate(20, [
                'o.public_id', 'o.status', 'o.total_minor', 'o.expires_at', 'money.code as currency', 'money.decimal_places',
            ]);

        return [
            'items' => $orders->getCollection()->map($this->presentOrder(...))->all(),
            'meta' => ['current_page' => $orders->currentPage(), 'last_page' => $orders->lastPage(), 'total' => $orders->total()],
        ];
    }

    public function cancel(int $customer, string $publicId): array
    {
        return DB::transaction(function () use ($customer, $publicId) {
            $order = DB::table('marketplace_orders')->where('customer_id', $customer)
                ->where('public_id', $publicId)->lockForUpdate()->first();
            abort_unless($order, 404);
            if ($order->status === 'cancelled') {
                return $this->order($customer, $publicId);
            }
            if ($order->status !== 'pending_payment' || $order->expires_at <= now()->utc()->toDateTimeString()) {
                throw ValidationException::withMessages(['order' => 'Only pending orders with an active hold can be cancelled.']);
            }
            $reservations = DB::table('marketplace_order_lines as line')
                ->join('stock_reservations as r', 'r.id', '=', 'line.stock_reservation_id')
                ->join('stock_balances as b', 'b.id', '=', 'r.stock_balance_id')
                ->where('line.marketplace_order_id', $order->id)->orderBy('b.id')->orderBy('r.id')
                ->get(['r.public_id', 'b.id as balance_id', 'b.organization_id']);
            foreach ($reservations as $reservation) {
                $this->stock->release($reservation->organization_id, $reservation->balance_id, $reservation->public_id);
            }
            DB::table('marketplace_orders')->where('id', $order->id)
                ->update(['status' => 'cancelled', 'updated_at' => now()]);

            return $this->order($customer, $publicId);
        }, 3);
    }

    private function presentOrder(object $order): object
    {
        if ($order->status === 'pending_payment' && $order->expires_at <= now()->utc()->toDateTimeString()) {
            $order->status = 'expired';
        }
        $order->expires_at = str_replace(' ', 'T', $order->expires_at).'Z';

        return $order;
    }
}
