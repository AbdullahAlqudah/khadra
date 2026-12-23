<?php

namespace App\Modules\Commerce\Http\Controllers;

use App\Modules\Commerce\Services\MarketplaceService;
use App\Modules\Commerce\Services\MarketplacePaymentService;
use App\Modules\Commerce\Services\MarketplaceFulfillmentService;
use App\Modules\Commerce\Services\MarketplaceReturnService;
use App\Modules\Commerce\Services\MarketplaceSettlementService;
use App\Modules\Commerce\Services\MarketplaceJournalService;
use App\Modules\Commerce\Services\SandboxPaymentGateway;
use App\Modules\Customers\Models\Customer;
use App\Modules\Partners\Models\PartnerActivity;
use App\Modules\Partners\Services\PartnerAccessService;
use App\Shared\Http\Responses\ApiResponse;
use App\Shared\Services\Authorization\ScopedAuthorizationService;
use App\Shared\Services\Authorization\WorkspaceContextService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MarketplaceController
{
    public function __construct(private readonly MarketplaceService $marketplace) {}

    public function offers(Request $request, string $slug)
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max:10000']]);
        $offers = $this->marketplace->activeOffers()->where('product.slug', $slug)
            ->whereRaw('b.on_hand_milli - b.reserved_milli >= 1000')
            ->orderBy('l.id')->paginate(20, [
                'l.public_id', 'o.commercial_name as seller_name', 'o.legal_name as seller_legal_name',
                'v.public_id as variant_public_id', 'v.name_ar', 'v.name_en', 'l.unit_price_minor',
                'money.code as currency', 'money.decimal_places',
            ]);

        return ApiResponse::success($offers->items(), meta: [
            'current_page' => $offers->currentPage(), 'last_page' => $offers->lastPage(), 'total' => $offers->total(),
        ]);
    }

    public function sellerInventory(Request $request, string $activity)
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max:10000']]);
        $seller = $this->seller($request, $activity);
        $inventory = $this->inventory($seller)
            ->leftJoin('seller_listings as l', fn ($join) => $join->on('l.stock_balance_id', '=', 'b.id')
                ->where('l.partner_activity_id', $seller->id))
            ->leftJoin('currencies as money', 'money.id', '=', 'l.currency_id')
            ->orderBy('b.id')->paginate(20, [
                'b.id as balance_id', 'w.code as warehouse_code', 'v.sku', 'v.name_ar', 'v.name_en',
                'l.public_id', 'l.is_active', 'l.unit_price_minor', 'money.code as currency',
            ]);

        return ApiResponse::success($inventory->items(), meta: [
            'current_page' => $inventory->currentPage(), 'last_page' => $inventory->lastPage(), 'total' => $inventory->total(),
        ]);
    }

    public function saveListing(Request $request, string $activity, int $balance)
    {
        $data = $request->validate([
            'currency' => ['required', 'string', 'size:3'],
            'unit_price_minor' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'is_active' => ['required', 'boolean'],
        ]);
        $seller = $this->seller($request, $activity);
        abort_unless($this->inventory($seller)->where('b.id', $balance)->exists(), 404);
        $currency = DB::table('currencies')->where('code', strtoupper($data['currency']))
            ->where('is_active', true)->value('id');
        if ($currency === null) {
            throw ValidationException::withMessages(['currency' => 'Choose an active currency.']);
        }
        $identity = ['partner_activity_id' => $seller->id, 'stock_balance_id' => $balance];
        $listing = DB::transaction(function () use ($identity, $data, $currency) {
            DB::table('seller_listings')->upsert([[
                ...$identity, 'public_id' => (string) Str::ulid(), 'currency_id' => $currency,
                'unit_price_minor' => $data['unit_price_minor'], 'is_active' => $data['is_active'],
                'created_at' => now(), 'updated_at' => now(),
            ]], ['stock_balance_id', 'partner_activity_id'], ['currency_id', 'unit_price_minor', 'is_active', 'updated_at']);

            return DB::table('seller_listings')->where($identity)->first(['public_id', 'unit_price_minor', 'is_active']);
        }, 3);

        return ApiResponse::success($listing);
    }

    public function cart(Request $request, string $customer)
    {
        return ApiResponse::success($this->marketplace->cart($this->customer($request, $customer)->id));
    }

    public function quantity(Request $request, string $customer, string $listing)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:999']]);
        $owner = $this->customer($request, $customer);

        return ApiResponse::success($this->marketplace->setQuantity($owner->id, $listing, (int) $data['quantity']));
    }

    public function checkout(Request $request, string $customer)
    {
        $data = $request->validate(['request_key' => ['required', 'string', 'regex:/\A[a-z0-9][a-z0-9:_-]{0,79}\z/']]);
        $owner = $this->customer($request, $customer);

        return ApiResponse::success($this->marketplace->checkout($owner->id, $request->user()->id, $data['request_key']));
    }

    public function order(Request $request, string $customer, string $order)
    {
        $owner = $this->customer($request, $customer);
        $data = $this->marketplace->order($owner->id, $order);

        $paymentState = app(
            \App\Modules\Commerce\Payments\OrderPaymentStateService::class
        )->inspect((int) $owner->id, $order);

        return ApiResponse::success([
            ...$data,
            'payment_state' => $paymentState,
            'sandbox_payment_available' => $paymentState['sandbox_available'],
            'shipping' => $data['order']->status === 'paid'
                ? app(MarketplaceFulfillmentService::class)->customerShipping($owner->id, $order)
                : null,
            'returns' => $data['order']->status === 'paid'
                ? app(MarketplaceReturnService::class)->customerReturns($owner->id, $order) : [],
        ]);
    }

    public function requestReturn(Request $request, string $customer, string $order, int $line, MarketplaceReturnService $returns)
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'reason' => ['required', 'string', 'max:1000'],
            'request_key' => ['required', 'string', 'regex:/\A[a-z0-9][a-z0-9:_-]{0,79}\z/'],
        ]);
        $owner = $this->customer($request, $customer);

        return ApiResponse::success($returns->requestReturn($owner->id, $order, $line, $request->user()->id, $data));
    }

    public function sellerReturns(Request $request, string $activity, MarketplaceReturnService $returns)
    {
        $data = $request->validate([
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'status' => ['nullable', 'in:requested,rejected,refunded'],
        ]);
        $result = $returns->sellerReturns($this->seller($request, $activity)->id, $data['status'] ?? null);

        return ApiResponse::success($result['items'], meta: [
            ...$result['meta'], 'sandbox_refunds_available' => app(SandboxPaymentGateway::class)->enabled(),
        ]);
    }

    public function decideReturn(Request $request, string $activity, string $return, MarketplaceReturnService $returns)
    {
        $seller = $this->seller($request, $activity);
        $data = $request->validate([
            'decision' => ['required', 'in:refund,reject'],
            'decision_note' => ['required', 'string', 'max:1000'],
            'restock' => ['required', 'boolean'],
        ]);
        if ($data['decision'] === 'reject' && $request->boolean('restock')) {
            throw \Illuminate\Validation\ValidationException::withMessages(['restock' => 'A rejected request cannot restore stock.']);
        }
        $data['restock'] = $request->boolean('restock');

        return ApiResponse::success($returns->decide($seller->id, $return, $request->user()->id, $data));
    }

    public function sellerSettlements(Request $request, string $activity, MarketplaceSettlementService $settlements)
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max:10000']]);
        $result = $settlements->sellerSettlements($this->seller($request, $activity)->id);

        return ApiResponse::success($result['items'], meta: $result['meta']);
    }

    public function settlementQueue(Request $request, MarketplaceSettlementService $settlements, SandboxPaymentGateway $gateway)
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max:10000']]);
        $result = $settlements->queue();

        return ApiResponse::success($result['items'], meta: [
            ...$result['meta'], 'sandbox_available' => $gateway->enabled(),
        ]);
    }

    public function recordSettlement(Request $request, string $shipment, MarketplaceSettlementService $settlements)
    {
        return ApiResponse::success($settlements->record($shipment, $request->user()->id));
    }

    public function journal(Request $request, MarketplaceJournalService $journal)
    {
        $data = $request->validate(['order' => ['nullable', 'ulid'], 'page' => ['nullable', 'integer', 'min:1', 'max:10000']]);
        $entries = $journal->entries($data['order'] ?? null);

        return ApiResponse::success($entries['items'], meta: $entries['meta']);
    }

    public function setDestination(Request $request, string $customer, string $order, MarketplaceFulfillmentService $shipping)
    {
        $owner = $this->customer($request, $customer);
        $destination = $request->validate([
            'recipient' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'regex:/\A\+?[0-9][0-9 ()-]{6,25}[0-9]\z/'],
            'governorate' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:500'],
        ]);
        $shipping->shippingDestination($owner->id, $order, $destination);

        return ApiResponse::success($shipping->customerShipping($owner->id, $order));
    }

    public function receiveShipment(Request $request, string $customer, string $order, string $shipment, MarketplaceFulfillmentService $shipping)
    {
        return ApiResponse::success($shipping->receive($this->customer($request, $customer)->id, $order, $shipment, $request->user()->id));
    }

    public function sellerOrders(Request $request, string $activity, MarketplaceFulfillmentService $shipping)
    {
        $data = $request->validate([
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'status' => ['nullable', 'in:awaiting_dispatch,dispatched,delivered'],
        ]);
        $orders = $shipping->sellerQueue($this->seller($request, $activity)->id, $data['status'] ?? null);

        return ApiResponse::success($orders['items'], meta: $orders['meta']);
    }

    public function sellerOrder(Request $request, string $activity, string $order, MarketplaceFulfillmentService $shipping)
    {
        return ApiResponse::success($shipping->sellerShipping($this->seller($request, $activity)->id, $order));
    }

    public function dispatch(Request $request, string $activity, string $order, MarketplaceFulfillmentService $shipping)
    {
        $seller = $this->seller($request, $activity);
        $tracking = $request->validate([
            'carrier' => ['required', 'string', 'max:100'],
            'tracking_code' => ['required', 'string', 'max:100'],
        ]);

        return ApiResponse::success($shipping->dispatch($seller->id, $order, $tracking, $request->user()->id));
    }

    public function orders(Request $request, string $customer)
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max:10000']]);
        $orders = $this->marketplace->orders($this->customer($request, $customer)->id);

        return ApiResponse::success($orders['items'], meta: $orders['meta']);
    }

    public function cancel(Request $request, string $customer, string $order)
    {
        return ApiResponse::success($this->marketplace->cancel($this->customer($request, $customer)->id, $order));
    }

    public function startPayment(Request $request, string $customer, string $order, SandboxPaymentGateway $gateway, MarketplacePaymentService $payments)
    {
        abort_unless($gateway->enabled(), 404);
        $attempt = $payments->start($this->customer($request, $customer)->id, $order);

        return ApiResponse::success(['public_id' => $attempt->public_id, 'status' => $attempt->status]);
    }

    public function simulatePayment(Request $request, string $customer, string $order, string $attempt, SandboxPaymentGateway $gateway, MarketplacePaymentService $payments)
    {
        abort_unless($gateway->enabled(), 404);
        $owner = $this->customer($request, $customer);
        $data = $request->validate(['outcome' => ['required', 'in:captured,failed']]);
        $payments->simulate($owner->id, $order, $attempt, $data['outcome']);

        return $this->order($request, $customer, $order);
    }

    public function paymentEvent(Request $request, SandboxPaymentGateway $gateway, MarketplacePaymentService $payments)
    {
        abort_unless($gateway->enabled(), 404);
        $body = $request->getContent();
        abort_if(strlen($body) > 4096, 413);
        abort_unless($gateway->accepts($body, $request->header('X-Khadra-Timestamp'), $request->header('X-Khadra-Signature')), 401);
        $payload = json_decode($body, true);
        abort_unless(is_array($payload), 422);
        $event = Validator::make($payload, [
            'event_id' => ['required', 'string', 'regex:/\A[a-z0-9][a-z0-9:_-]{0,79}\z/'],
            'attempt' => ['required', 'ulid'],
            'amount_minor' => ['required', 'integer', 'min:1'],
            'currency' => ['required', 'string', 'regex:/\A[A-Z]{3}\z/'],
            'outcome' => ['required', 'in:captured,failed'],
        ])->validate();
        $payments->record($event, hash('sha256', $body));

        return response()->noContent();
    }

    private function customer(Request $request, string $publicId): Customer
    {
        $actor = $request->user();
        app(WorkspaceContextService::class)->resolve($actor, 'customer:'.$publicId, 'customer', true);
        $customer = Customer::query()->where('public_id', $publicId)->where('status', 'active')->firstOrFail();
        if ($customer->organization_id !== null) {
            abort_unless(app(ScopedAuthorizationService::class)->canManage($actor, $customer->organization_id), 403);
        }

        return $customer;
    }

    private function seller(Request $request, string $publicId): PartnerActivity
    {
        $seller = PartnerActivity::query()->with(['activity', 'partner'])->where('public_id', $publicId)->firstOrFail();
        abort_unless(
            $seller->activity?->code === 'marketplace_seller' && $seller->activity->is_active
            && $seller->partner?->partner_type === 'organization'
            && app(PartnerAccessService::class)->canOperateActivity($request->user(), $seller->partner, $seller),
            403
        );

        return $seller;
    }

    private function inventory(PartnerActivity $seller): Builder
    {
        return DB::table('stock_balances as b')
            ->join('warehouses as w', 'w.id', '=', 'b.warehouse_id')
            ->join('inventory_items as i', 'i.id', '=', 'b.inventory_item_id')
            ->join('product_variants as v', 'v.id', '=', 'i.product_variant_id')
            ->where('b.organization_id', $seller->partner->organization_id);
    }
}
