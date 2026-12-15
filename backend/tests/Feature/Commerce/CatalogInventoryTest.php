<?php

namespace Tests\Feature\Commerce;

use App\Modules\Inventory\Services\StockService;
use App\Modules\Commerce\Services\SandboxPaymentGateway;
use App\Modules\Commerce\Services\MarketplaceJournalService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Support\CreatesAuthenticationTestData;
use Tests\Support\CreatesPartnerTestData;
use Tests\TestCase;

class CatalogInventoryTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesPartnerTestData;
    use CreatesAuthenticationTestData;

    public function test_procurement_approval_partial_receipts_and_replay_are_scope_safe(): void
    {
        [$organizationId, $first, $warehouse] = $this->balance();
        [$foreignOrganization] = $this->balance();
        $organization = \App\Modules\Organizations\Models\Organization::findOrFail($organizationId);
        $foreign = \App\Modules\Organizations\Models\Organization::findOrFail($foreignOrganization);
        $variant = DB::table('stock_balances as b')->join('inventory_items as i', 'i.id', '=', 'b.inventory_item_id')
            ->where('b.id', $first)->value('i.product_variant_id');
        $partner = $this->createOrganizationTestPartner();
        $activity = \App\Modules\Partners\Models\Activity::query()->where('code', 'supplier')->first()
            ?? $this->createTestActivity('supplier');
        $supplier = $this->createTestPartnerActivity($partner, $activity);
        $profile = DB::table('supplier_profiles')->insertGetId(['partner_activity_id' => $supplier->id]);
        DB::table('currencies')->upsert([[
            'code' => 'JOD', 'name_ar' => 'دينار', 'name_en' => 'Dinar', 'symbol' => 'JD',
            'decimal_places' => 3, 'is_active' => true,
        ]], ['code'], ['is_active']);
        $currency = DB::table('currencies')->where('code', 'JOD')->value('id');
        $this->configureAuthenticationRequests();
        $actor = $this->createAuthenticationUser();
        $this->postJson('/api/v1/auth/login', $this->loginCredentials($actor))->assertOk();
        $actor->assignRole(Role::findOrCreate('super_admin', 'web'));
        foreach (['procurement.view', 'procurement.create', 'procurement.approve', 'procurement.update', 'inventory.update'] as $permission) {
            $actor->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->createTwoFactorSettings($actor);
        $this->actingAs($actor->fresh(), 'web');
        $base = "/api/v1/admin/procurement/organizations/{$organization->public_id}";
        $this->getJson("{$base}/options")->assertOk()->assertJsonCount(1, 'data.warehouses');
        $request = $this->postJson("{$base}/requests", [
            'lines' => [['product_variant_id' => $variant, 'quantity_milli' => 2500]],
        ])->assertCreated();
        $requestId = $request->json('data.request.public_id');
        $requestLine = $request->json('data.lines.0.id');
        $this->postJson("{$base}/requests/{$requestId}/submit")->assertOk();
        $this->postJson("{$base}/requests/{$requestId}/decision", ['decision' => 'approved'])->assertUnprocessable();
        app(\App\Modules\Procurement\Services\PurchaseRequestService::class)
            ->decide($organizationId, $requestId, $this->createTestUser()->id, 'approved');
        $order = $this->postJson("{$base}/orders", [
            'purchase_request_public_id' => $requestId, 'supplier_profile_id' => $profile,
            'warehouse_id' => $warehouse, 'currency_id' => $currency, 'request_key' => 'test-order',
            'lines' => [['purchase_request_line_id' => $requestLine, 'quantity_milli' => 2500, 'unit_price' => '1.250']],
        ])->assertCreated();
        $orderId = $order->json('data.order.public_id');
        $line = $order->json('data.lines.0.id');
        $receipt = [
            'purchase_order_public_id' => $orderId, 'request_key' => 'test-receipt-1',
            'lines' => [['purchase_order_line_id' => $line, 'received_milli' => 1500, 'accepted_milli' => 1250,
                'rejected_milli' => 250, 'inspection_notes' => 'Damaged']],
        ];
        $this->getJson("/api/v1/admin/procurement/organizations/{$foreign->public_id}/orders/{$orderId}")->assertNotFound();
        $this->postJson("{$base}/receipts", $receipt)->assertUnprocessable();
        $this->postJson("{$base}/orders/{$orderId}/issue")->assertOk();
        $receiptId = $this->postJson("{$base}/receipts", $receipt)->assertCreated()->json('data.receipt.public_id');
        $this->postJson("{$base}/receipts", $receipt)->assertCreated()->assertJsonPath('data.receipt.public_id', $receiptId);
        $this->postJson("{$base}/receipts", [...$receipt, 'notes' => 'A different delivery'])->assertUnprocessable();
        $this->getJson("{$base}/orders/{$orderId}")->assertOk()->assertJsonPath('data.order.status', 'partially_received');
        $this->postJson("{$base}/receipts", [
            ...$receipt, 'request_key' => 'excess',
            'lines' => [['purchase_order_line_id' => $line, 'received_milli' => 1001, 'accepted_milli' => 1001, 'rejected_milli' => 0]],
        ])->assertUnprocessable();
        $this->postJson("{$base}/receipts", [
            ...$receipt, 'request_key' => 'test-receipt-2',
            'lines' => [['purchase_order_line_id' => $line, 'received_milli' => 1000, 'accepted_milli' => 1000, 'rejected_milli' => 0]],
        ])->assertCreated();
        $this->getJson("{$base}/orders/{$orderId}")->assertOk()->assertJsonPath('data.order.status', 'received');
        $this->assertDatabaseHas('stock_balances', ['id' => $first, 'on_hand_milli' => 2250]);
        $this->assertSame(2, DB::table('stock_movements')->where('kind', 'purchase_receipt')->where('stock_balance_id', $first)->count());
    }


    public function test_journal_reconciliation_backfills_missing_entries_and_reports_mismatches(): void
    {
        $actor = $this->createTestUser();
        $customer = $this->createTestCustomer(['customer_type' => 'individual', 'user_id' => $actor->id]);
        $currency = DB::table('currencies')->value('id');
        if (!$currency) {
            $currency = DB::table('currencies')->insertGetId([
                'code' => 'JOD', 'name_ar' => 'دينار', 'name_en' => 'Dinar', 'symbol' => 'JD', 'decimal_places' => 3,
            ]);
        }
        $code = DB::table('currencies')->where('id', $currency)->value('code');
        $order = DB::table('marketplace_orders')->insertGetId([
            'public_id' => (string) Str::ulid(), 'customer_id' => $customer->id,
            'placed_by_user_id' => $actor->id, 'currency_id' => $currency, 'request_key' => 'test-backfill',
            'total_minor' => 1200, 'status' => 'paid', 'expires_at' => now()->addMinute(),
        ]);
        $source = (string) Str::ulid();
        DB::table('marketplace_payment_attempts')->insert([
            'public_id' => $source, 'marketplace_order_id' => $order, 'provider' => 'sandbox',
            'status' => 'captured', 'amount_minor' => 1200, 'currency' => $code, 'captured_at' => now(),
        ]);
        $journal = app(MarketplaceJournalService::class);
        $this->assertSame(1, $journal->reconcile()['missing']);
        $this->artisan('khadra:reconcile-marketplace-journal')->assertFailed();
        $this->assertDatabaseMissing('marketplace_journal_entries', ['source_public_id' => $source]);
        $this->artisan('khadra:reconcile-marketplace-journal --apply')->assertFailed();
        config([
            'marketplace.sandbox_payments.enabled' => true,
            'marketplace.sandbox_payments.webhook_secret' => str_repeat('b', 48),
        ]);
        $this->artisan('khadra:reconcile-marketplace-journal --apply')->assertSuccessful();
        $this->artisan('khadra:reconcile-marketplace-journal --apply')->assertSuccessful();
        $entry = DB::table('marketplace_journal_entries')->where('source_public_id', $source)->sole();
        $this->assertDatabaseHas('marketplace_journal_lines', ['entry_id' => $entry->id, 'account_code' => 'sandbox_clearing', 'debit_minor' => 1200]);
        $this->assertDatabaseHas('marketplace_journal_lines', ['entry_id' => $entry->id, 'account_code' => 'unsettled_proceeds', 'credit_minor' => 1200]);
        DB::table('marketplace_journal_lines')->where('entry_id', $entry->id)->where('account_code', 'sandbox_clearing')
            ->update(['debit_minor' => 1199]);
        $this->assertSame(1, $journal->reconcile()['mismatched']);
        $this->artisan('khadra:reconcile-marketplace-journal --apply')->assertFailed();
        $this->assertDatabaseHas('marketplace_journal_lines', ['entry_id' => $entry->id, 'account_code' => 'sandbox_clearing', 'debit_minor' => 1199]);
    }

    public function test_seller_offers_customer_scope_price_confirmation_and_checkout_replay(): void
    {
        [$organization, $balance] = $this->balance();
        [, $foreignBalance] = $this->balance();
        $seller = $this->createAuthenticationUser();
        $membership = $this->createTestMembership(
            \App\Modules\Organizations\Models\Organization::findOrFail($organization),
            $seller,
            ['membership_role' => 'owner']
        );
        $this->assertSame('owner', $membership->membership_role);
        $partner = $this->createTestPartner(['partner_type' => 'organization', 'organization_id' => $organization]);
        $activity = \App\Modules\Partners\Models\Activity::query()->where('code', 'marketplace_seller')->first()
            ?? $this->createTestActivity('marketplace_seller');
        $approved = $this->createTestPartnerActivity($partner, $activity);
        $customer = $this->createTestCustomer(['customer_type' => 'individual', 'user_id' => $seller->id]);
        $other = $this->createTestCustomer(['customer_type' => 'individual', 'user_id' => $this->createTestUser()->id]);
        DB::table('currencies')->upsert([[
            'code' => 'JOD', 'name_ar' => 'دينار أردني', 'name_en' => 'Jordanian dinar',
            'symbol' => 'JD', 'decimal_places' => 3, 'is_active' => true,
        ]], ['code'], ['is_active']);
        app(StockService::class)->adjust($organization, $balance, 2000, 'opening', 'Opening stock', $seller->id);
        $slug = DB::table('stock_balances as b')->join('inventory_items as i', 'i.id', '=', 'b.inventory_item_id')
            ->join('product_variants as v', 'v.id', '=', 'i.product_variant_id')->join('products as p', 'p.id', '=', 'v.product_id')
            ->where('b.id', $balance)->value('p.slug');
        $this->configureAuthenticationRequests();
        $this->postJson('/api/v1/auth/login', $this->loginCredentials($seller))->assertOk();
        $sellerPath = "/api/v1/marketplace/sellers/{$approved->public_id}/inventory";
        $quote = ['currency' => 'JOD', 'unit_price_minor' => 2750, 'is_active' => true];
        $this->putJson("{$sellerPath}/{$foreignBalance}/listing", $quote)->assertNotFound();
        $listing = $this->putJson("{$sellerPath}/{$balance}/listing", $quote)->assertOk()->json('data.public_id');
        $offers = '/api/v1/catalog/products/'.$slug.'/offers';
        $this->getJson($offers)->assertOk()->assertJsonPath('data.0.public_id', $listing);

        $base = "/api/v1/marketplace/customers/{$customer->public_id}";
        $this->putJson("{$base}/cart/{$listing}", ['quantity' => 2])->assertOk()->assertJsonPath('data.0.unit_price_minor', 2750);
        $this->putJson("{$sellerPath}/{$balance}/listing", [...$quote, 'unit_price_minor' => 2900])->assertOk();
        $this->postJson("{$base}/checkout", ['request_key' => 'checkout-1'])
            ->assertUnprocessable()->assertJsonValidationErrors('cart');
        $this->putJson("{$base}/cart/{$listing}", ['quantity' => 2])->assertOk();
        [, $extraBalance] = $this->balance($organization);
        app(StockService::class)->adjust($organization, $extraBalance, 1000, 'opening', 'Opening stock', $seller->id);
        $extra = $this->putJson("{$sellerPath}/{$extraBalance}/listing", $quote)->assertOk()->json('data.public_id');
        $this->putJson("{$base}/cart/{$extra}", ['quantity' => 2])->assertOk();
        $this->postJson("{$base}/checkout", ['request_key' => 'checkout-1'])
            ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->assertDatabaseMissing('marketplace_orders', ['customer_id' => $customer->id, 'request_key' => 'checkout-1']);
        $this->assertDatabaseHas('stock_balances', ['id' => $balance, 'reserved_milli' => 0]);
        $this->getJson("{$base}/cart")->assertOk()->assertJsonCount(2, 'data');
        $this->putJson("{$base}/cart/{$extra}", ['quantity' => 0])->assertOk();
        $response = $this->postJson("{$base}/checkout", ['request_key' => 'checkout-1'])->assertOk()
            ->assertJsonPath('data.order.total_minor', 5800)->assertJsonPath('data.order.status', 'pending_payment')
            ->assertJsonPath('data.lines.0.unit_price_minor', 2900);
        $order = $response->json('data.order.public_id');
        $this->postJson("{$base}/checkout", ['request_key' => 'checkout-1'])->assertOk()
            ->assertJsonPath('data.order.public_id', $order);
        $this->getJson("{$base}/cart")->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($offers)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/marketplace/customers/{$other->public_id}/orders/{$order}")->assertNotFound();
        $this->assertDatabaseHas('stock_balances', ['id' => $balance, 'on_hand_milli' => 2000, 'reserved_milli' => 2000]);
        $this->assertSame(1, DB::table('stock_reservations')->where('stock_balance_id', $balance)->count());
        $this->getJson("{$base}/orders")->assertOk()->assertJsonPath('data.0.public_id', $order);
        $this->postJson("{$base}/orders/{$order}/payments")->assertNotFound();
        config([
            'marketplace.sandbox_payments.enabled' => true,
            'marketplace.sandbox_payments.webhook_secret' => str_repeat('a', 48),
        ]);
        $cancelledAttempt = $this->postJson("{$base}/orders/{$order}/payments")->assertOk()->json('data.public_id');
        $this->postJson("{$base}/orders/{$order}/cancel")->assertOk()->assertJsonPath('data.order.status', 'cancelled');
        $this->postJson("{$base}/orders/{$order}/cancel")->assertOk()->assertJsonPath('data.order.status', 'cancelled');
        $this->postJson("{$base}/orders/{$order}/payments/{$cancelledAttempt}/simulate", ['outcome' => 'captured'])
            ->assertUnprocessable();
        $this->assertDatabaseHas('stock_balances', ['id' => $balance, 'on_hand_milli' => 2000, 'reserved_milli' => 0]);
        $this->getJson($offers)->assertOk()->assertJsonCount(1, 'data');

        $this->putJson("{$base}/cart/{$listing}", ['quantity' => 2])->assertOk();
        $paidOrder = $this->postJson("{$base}/checkout", ['request_key' => 'checkout-2'])->assertOk()->json('data.order.public_id');
        $paymentPath = "{$base}/orders/{$paidOrder}/payments";
        $attempt = $this->postJson($paymentPath)->assertOk()->json('data.public_id');
        $this->postJson($paymentPath)->assertOk()->assertJsonPath('data.public_id', $attempt);
        $this->postJson("{$paymentPath}/{$attempt}/simulate", ['outcome' => 'failed'])->assertOk()
            ->assertJsonPath('data.order.status', 'pending_payment');
        $retry = $this->postJson($paymentPath)->assertOk()->json('data.public_id');
        $this->assertNotSame($attempt, $retry);
        $event = ['event_id' => 'capture-1', 'attempt' => $retry, 'amount_minor' => 5800, 'currency' => 'JOD', 'outcome' => 'captured'];
        $webhook = function (array $payload, ?string $timestamp = null, bool $signed = true) {
            $timestamp ??= (string) now()->timestamp;
            $body = json_encode($payload, JSON_THROW_ON_ERROR);
            return $this->call('POST', '/api/v1/marketplace/webhooks/sandbox', [], [], [], [
                'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_KHADRA_TIMESTAMP' => $timestamp,
                'HTTP_X_KHADRA_SIGNATURE' => $signed ? app(SandboxPaymentGateway::class)->sign($body, $timestamp) : 'invalid',
            ], $body);
        };
        $webhook($event, signed: false)->assertUnauthorized();
        $webhook($event, (string) now()->subMinutes(6)->timestamp)->assertUnauthorized();
        $webhook([...$event, 'amount_minor' => 1])->assertUnprocessable();
        $webhook([...$event, 'currency' => 'USD'])->assertUnprocessable();
        $webhook($event)->assertNoContent();
        $webhook($event)->assertNoContent();
        $webhook([...$event, 'outcome' => 'failed'])->assertUnprocessable()->assertJsonValidationErrors('event');
        $this->getJson("{$base}/orders/{$paidOrder}")->assertOk()->assertJsonPath('data.order.status', 'paid');
        $this->assertDatabaseHas('stock_balances', ['id' => $balance, 'on_hand_milli' => 0, 'reserved_milli' => 0]);
        $this->assertSame(1, DB::table('stock_movements')->where('stock_balance_id', $balance)->where('kind', 'consumed')->count());

        $sellerOrders = "/api/v1/marketplace/sellers/{$approved->public_id}/orders";
        $this->getJson($sellerOrders)->assertOk()->assertJsonCount(0, 'data');
        $destination = ['recipient' => 'Test recipient', 'phone' => '+962790000000', 'governorate' => 'Amman', 'address' => 'Private test address'];
        $this->putJson("{$base}/orders/{$paidOrder}/destination", $destination)->assertOk()
            ->assertJsonPath('data.destination_saved', true)->assertJsonMissingPath('data.destination');
        $stored = DB::table('marketplace_orders')->where('public_id', $paidOrder)->value('delivery_destination');
        $this->assertStringNotContainsString($destination['address'], $stored);
        $this->getJson($sellerOrders)->assertOk()->assertJsonPath('data.0.order_public_id', $paidOrder);
        $this->getJson("{$sellerOrders}/{$paidOrder}")->assertOk()
            ->assertJsonPath('data.destination.address', $destination['address'])->assertJsonCount(1, 'data.lines');

        $foreign = $this->createOrganizationTestPartner();
        $this->createTestMembership($foreign->organization, $seller, ['membership_role' => 'owner']);
        $foreignActivity = $this->createTestPartnerActivity($foreign, $activity);
        $foreignOrders = "/api/v1/marketplace/sellers/{$foreignActivity->public_id}/orders";
        $this->getJson($foreignOrders)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("{$foreignOrders}/{$paidOrder}")->assertNotFound();

        $tracking = ['carrier' => 'Test carrier', 'tracking_code' => 'TEST-001'];
        $shipment = $this->postJson("{$sellerOrders}/{$paidOrder}/dispatch", $tracking)
            ->assertOk()->json('data.shipment.public_id');
        $this->postJson("{$sellerOrders}/{$paidOrder}/dispatch", $tracking)
            ->assertOk()->assertJsonPath('data.shipment.public_id', $shipment);
        $this->putJson("{$base}/orders/{$paidOrder}/destination", $destination)->assertUnprocessable();
        $this->getJson("{$base}/orders/{$paidOrder}")->assertOk()->assertJsonPath('data.shipping.shipments.0.tracking_code', 'TEST-001');
        $line = $this->getJson("{$base}/orders/{$paidOrder}")->json('data.lines.0.line_id');
        $returnPath = "{$base}/orders/{$paidOrder}/lines/{$line}/returns";
        $details = ['quantity' => 1, 'reason' => 'Item returned after delivery', 'request_key' => 'return-1'];
        $this->postJson($returnPath, $details)->assertUnprocessable();
        config(['marketplace.sandbox_settlement.commission_bps' => 375, 'marketplace.sandbox_settlement.return_days' => 1]);
        $this->postJson("{$base}/orders/{$paidOrder}/shipments/{$shipment}/receive")
            ->assertOk()->assertJsonPath('data.shipments.0.public_id', $shipment);
        $this->assertDatabaseHas('marketplace_shipments', ['public_id' => $shipment, 'received_by' => $seller->id]);

        $return = $this->postJson($returnPath, $details)->assertOk()->json('data.public_id');
        $this->postJson($returnPath, $details)->assertOk()->assertJsonPath('data.public_id', $return);
        $this->postJson($returnPath, [...$details, 'quantity' => 2, 'request_key' => 'excess-return'])->assertUnprocessable();
        $decision = ['decision' => 'refund', 'decision_note' => 'Received and inspected', 'restock' => true];
        $this->postJson("/api/v1/marketplace/sellers/{$foreignActivity->public_id}/returns/{$return}/decision", $decision)
            ->assertNotFound();
        $decisionPath = "/api/v1/marketplace/sellers/{$approved->public_id}/returns/{$return}/decision";
        $this->postJson($decisionPath, $decision)->assertOk()
            ->assertJsonPath('data.status', 'refunded')->assertJsonPath('data.refund_minor', 2900);
        $this->postJson($decisionPath, $decision)->assertOk()->assertJsonPath('data.refund_minor', 2900);
        $this->postJson($decisionPath, [...$decision, 'restock' => false])->assertUnprocessable();
        $this->getJson("{$base}/orders/{$paidOrder}")->assertOk()->assertJsonPath('data.returns.0.status', 'refunded');
        $this->assertSame(1, DB::table('stock_movements')->where('request_key', 'return:'.strtolower($return))->count());
        $withoutRestock = $this->postJson($returnPath, [...$details, 'request_key' => 'return-2'])->assertOk()->json('data.public_id');
        $this->postJson("/api/v1/marketplace/sellers/{$approved->public_id}/returns/{$withoutRestock}/decision", [
            ...$decision, 'restock' => false, 'decision_note' => 'Damaged item',
        ])->assertOk()->assertJsonPath('data.refund_minor', 2900);
        $this->assertDatabaseMissing('stock_movements', ['request_key' => 'return:'.strtolower($withoutRestock)]);
        $this->postJson($returnPath, [...$details, 'request_key' => 'exhausted-return'])->assertUnprocessable();
        $this->assertDatabaseHas('stock_balances', ['id' => $balance, 'on_hand_milli' => 1000, 'reserved_milli' => 0]);

        $this->putJson("{$base}/cart/{$listing}", ['quantity' => 1])->assertOk();
        $oldOrder = $this->postJson("{$base}/checkout", ['request_key' => 'checkout-3'])->assertOk()->json('data.order.public_id');
        $oldAttempt = $this->postJson("{$base}/orders/{$oldOrder}/payments")->assertOk()->json('data.public_id');
        $this->travel(16)->minutes();
        try {
            $webhook([...$event, 'attempt' => $oldAttempt, 'amount_minor' => 2900, 'event_id' => 'expired-capture'])->assertUnprocessable();
            $this->getJson("{$base}/orders/{$oldOrder}")->assertOk()->assertJsonPath('data.order.status', 'expired');
            $this->artisan('khadra:expire-stock-reservations')->assertSuccessful();
            $this->assertDatabaseHas('stock_balances', ['id' => $balance, 'on_hand_milli' => 1000, 'reserved_milli' => 0]);
        } finally {
            $this->travelBack();
        }

        $this->travel(2)->minutes();
        try {
            $this->assertSandboxSettlement($seller, $balance, $base, $sellerOrders, $approved->public_id, $foreignActivity->public_id, $listing, $destination, $shipment);
        } finally {
            $this->travelBack();
        }
    }

    private function assertSandboxSettlement($actor, int $balance, string $base, string $sellerOrders, string $seller, string $foreignSeller, string $listing, array $destination, string $refundedShipment): void
    {
        config(['marketplace.sandbox_settlement.commission_bps' => 375, 'marketplace.sandbox_settlement.return_days' => 1]);
        $this->putJson("{$base}/cart/{$listing}", ['quantity' => 1])->assertOk();
        $order = $this->postJson("{$base}/checkout", ['request_key' => 'checkout-settlement'])->assertOk()->json('data.order.public_id');
        $attempt = $this->postJson("{$base}/orders/{$order}/payments")->assertOk()->json('data.public_id');
        $this->postJson("{$base}/orders/{$order}/payments/{$attempt}/simulate", ['outcome' => 'captured'])->assertOk();
        $this->putJson("{$base}/orders/{$order}/destination", $destination)->assertOk();
        $shipment = $this->postJson("{$sellerOrders}/{$order}/dispatch", ['carrier' => 'Test', 'tracking_code' => 'SETTLE'])
            ->assertOk()->json('data.shipment.public_id');
        $this->postJson("{$base}/orders/{$order}/shipments/{$shipment}/receive")->assertOk();
        $line = $this->getJson("{$base}/orders/{$order}")->assertOk()->json('data.lines.0.line_id');
        $returnPath = "{$base}/orders/{$order}/lines/{$line}/returns";
        $details = ['request_key' => 'settlement-return', 'reason' => 'Test review', 'quantity' => 1];
        $return = $this->postJson($returnPath, $details)->assertOk()->json('data.public_id');
        $finance = '/api/v1/admin/marketplace/settlements';
        $this->postJson("{$finance}/{$shipment}")->assertForbidden();
        $actor->assignRole(Role::findOrCreate('admin', 'web'));
        foreach (['finance.view', 'finance.approve'] as $permission) {
            $actor->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->createTwoFactorSettings($actor);
        $this->actingAs($actor->fresh(), 'web');
        $this->postJson("{$finance}/{$shipment}")->assertUnprocessable();
        config(['marketplace.sandbox_settlement.commission_bps' => 1000]);
        $this->travel(2)->days();
        $this->getJson($finance)->assertOk()->assertJsonPath('data.0.shipment_public_id', $shipment);
        $this->postJson("{$finance}/{$shipment}")->assertUnprocessable()->assertJsonValidationErrors('settlement');
        $this->postJson("/api/v1/marketplace/sellers/{$seller}/returns/{$return}/decision", [
            'decision' => 'reject', 'decision_note' => 'Test denial', 'restock' => false,
        ])->assertOk();
        $capture = DB::table('marketplace_payment_attempts')->where('public_id', $attempt);
        $capture->update(['amount_minor' => 1]);
        $this->postJson("{$finance}/{$shipment}")->assertUnprocessable()->assertJsonValidationErrors('settlement');
        $capture->update(['amount_minor' => 2900]);
        $response = $this->postJson("{$finance}/{$shipment}")->assertOk()
            ->assertJsonPath('data.gross_minor', 2900)->assertJsonPath('data.refund_minor', 0)
            ->assertJsonPath('data.commission_bps', 375)->assertJsonPath('data.commission_minor', 109)
            ->assertJsonPath('data.net_minor', 2791);
        $settlement = $response->json('data.public_id');
        $this->postJson("{$finance}/{$shipment}")->assertOk()->assertJsonPath('data.public_id', $settlement);
        $this->postJson("{$finance}/{$refundedShipment}")->assertOk()
            ->assertJsonPath('data.gross_minor', 5800)->assertJsonPath('data.refund_minor', 5800)
            ->assertJsonPath('data.commission_minor', 0)->assertJsonPath('data.net_minor', 0);
        $this->getJson("/api/v1/marketplace/sellers/{$seller}/settlements")->assertOk()->assertJsonCount(2, 'data');
        $this->getJson("/api/v1/marketplace/sellers/{$foreignSeller}/settlements")->assertOk()->assertJsonCount(0, 'data');
        $this->postJson($returnPath, [...$details, 'request_key' => 'late-return'])->assertUnprocessable()->assertJsonValidationErrors('return');
        $this->assertDatabaseHas('stock_balances', ['id' => $balance, 'on_hand_milli' => 0, 'reserved_milli' => 0]);
        $journal = '/api/v1/admin/marketplace/journal';
        $this->getJson("{$journal}?order={$order}")->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame(6, app(MarketplaceJournalService::class)->reconcile()['matched']);
        $this->assertSame(0, app(MarketplaceJournalService::class)->reconcile()['mismatched']);
    }

    public function test_admin_publishes_a_product_and_provisions_and_adjusts_organization_inventory(): void
    {
        $organization = $this->createTestOrganization();
        $other = $this->createTestOrganization();
        $slug = strtolower((string) Str::ulid());
        DB::table('units')->insert(['code' => $slug, 'name_ar' => 'قطعة', 'name_en' => 'piece', 'symbol' => 'pc', 'dimension' => 'count']);
        $this->configureAuthenticationRequests();
        $this->postJson('/api/v1/admin/catalog/categories', [])->assertUnauthorized();
        $user = $this->createAuthenticationUser();
        $this->postJson('/api/v1/auth/login', $this->loginCredentials($user))->assertOk();
        $user->assignRole(Role::findOrCreate('admin', 'web'));
        foreach (['categories.create', 'products.create', 'products.approve', 'warehouses.create', 'inventory.create', 'inventory.view', 'inventory.update'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->createTwoFactorSettings($user);

        $category = $this->postJson('/api/v1/admin/catalog/categories', [
            'slug' => 'category-'.$slug, 'name_ar' => 'نباتات', 'name_en' => 'Plants',
        ])->assertCreated()->json('data.public_id');
        $product = $this->postJson('/api/v1/admin/catalog/products', [
            'category_public_id' => $category, 'slug' => $slug, 'name_ar' => 'نبتة', 'name_en' => 'Plant',
            'variants' => [['sku' => 'sku-'.$slug, 'name_ar' => 'صغير', 'name_en' => 'Small', 'unit_code' => $slug]],
        ])->assertCreated()->json('data.public_id');
        $catalogPath = '/api/v1/catalog/products/'.$slug;
        $this->getJson($catalogPath)->assertNotFound();
        $this->postJson("/api/v1/admin/catalog/products/{$product}/publish")->assertOk();
        $variant = $this->getJson($catalogPath)->assertOk()->json('data.variants.0.public_id');

        $inventory = '/api/v1/admin/inventory/organizations/'.$organization->public_id;
        $warehouse = $this->postJson($inventory.'/warehouses', [
            'code' => 'main', 'name_ar' => 'مستودع', 'name_en' => 'Warehouse',
        ])->assertCreated()->json('data.public_id');
        $payload = ['warehouse_public_id' => $warehouse, 'variant_public_id' => $variant];
        $this->postJson('/api/v1/admin/inventory/organizations/'.$other->public_id.'/balances', $payload)->assertNotFound();
        $balance = $this->postJson($inventory.'/balances', $payload)->assertOk()->json('data.id');
        $this->postJson($inventory.'/balances', $payload)->assertOk()->assertJsonPath('data.id', $balance);
        $adjustment = ['delta_milli' => 1500, 'request_key' => 'count-1', 'reason' => 'Initial count'];
        $this->postJson($inventory."/balances/{$balance}/adjustments", $adjustment)->assertOk();
        $this->postJson($inventory."/balances/{$balance}/adjustments", $adjustment)->assertOk();
        $this->getJson($inventory.'/balances')->assertOk()->assertJsonPath('data.0.on_hand_milli', 1500);
    }

    public function test_catalog_only_exposes_published_products_and_active_variants(): void
    {
        $data = $this->catalog();
        $draft = $this->catalog('draft');
        $hidden = $this->catalog('published', false);
        $this->getJson('/api/v1/catalog/products?search='.$data['slug'])
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', $data['slug']);
        $this->getJson('/api/v1/catalog/products/'.$data['slug'])
            ->assertOk()->assertJsonCount(1, 'data.variants')
            ->assertJsonPath('data.variants.0.sku', $data['sku'])
            ->assertJsonMissingPath('data.id')->assertJsonMissingPath('data.variants.0.id');
        $this->getJson('/api/v1/catalog/products/'.$draft['slug'])->assertNotFound();
        $this->getJson('/api/v1/catalog/products/'.$hidden['slug'])->assertNotFound();
    }

    public function test_adjustment_and_reservation_retries_do_not_duplicate_movements(): void
    {
        [$organization, $balance] = $this->balance();
        $actor = $this->createTestUser()->id;
        $stock = app(StockService::class);
        $expiry = now()->addMinutes(5);
        $stock->adjust($organization, $balance, 3000, 'receipt-1', 'Opening count', $actor);
        $stock->adjust($organization, $balance, 3000, 'receipt-1', 'Opening count', $actor);
        $hold = $stock->hold($organization, $balance, 1000, 'order-1', $expiry);
        $this->assertSame($hold->public_id, $stock->hold($organization, $balance, 1000, 'order-1', $expiry)->public_id);
        $this->assertSame('consumed', $stock->consume($organization, $balance, $hold->public_id)->status);
        $this->assertSame('consumed', $stock->consume($organization, $balance, $hold->public_id)->status);
        $this->assertDatabaseHas('stock_balances', ['id' => $balance, 'on_hand_milli' => 2000, 'reserved_milli' => 0]);
        $this->assertSame(3, DB::table('stock_movements')->where('stock_balance_id', $balance)->count());
    }

    public function test_insufficient_hold_leaves_no_partial_reservation(): void
    {
        [$organization, $balance] = $this->balance();
        $stock = app(StockService::class);
        $stock->adjust($organization, $balance, 1000, 'receive-1', 'Opening count', $this->createTestUser()->id);
        $stock->hold($organization, $balance, 900, 'order-1', now()->addMinutes(5));

        try {
            $stock->hold($organization, $balance, 200, 'order-2', now()->addMinutes(5));
            $this->fail('Insufficient stock was accepted.');
        } catch (ValidationException) {
            $this->assertDatabaseMissing('stock_reservations', ['stock_balance_id' => $balance, 'request_key' => 'order-2']);
            $this->assertDatabaseHas('stock_balances', ['id' => $balance, 'on_hand_milli' => 1000, 'reserved_milli' => 900]);
        }
    }

    public function test_expired_hold_cannot_be_consumed_and_can_be_released_by_expiration(): void
    {
        [$organization, $balance] = $this->balance();
        $stock = app(StockService::class);
        $stock->adjust($organization, $balance, 1000, 'receive-1', 'Opening count', $this->createTestUser()->id);
        $hold = $stock->hold($organization, $balance, 1000, 'order-1', now()->addMinute());
        $this->travel(2)->minutes();
        try {
            $stock->consume($organization, $balance, $hold->public_id);
            $this->fail('Expired inventory was consumed.');
        } catch (ValidationException) {
            $this->artisan('khadra:expire-stock-reservations')->assertSuccessful();
            $this->assertDatabaseHas('stock_reservations', ['public_id' => $hold->public_id, 'status' => 'expired']);
            $this->assertDatabaseHas('stock_balances', ['id' => $balance, 'on_hand_milli' => 1000, 'reserved_milli' => 0]);
        } finally {
            $this->travelBack();
        }
    }

    public function test_service_cannot_change_another_organizations_balance(): void
    {
        [, $balance] = $this->balance();
        $other = $this->createTestOrganization()->id;
        $this->expectException(NotFoundHttpException::class);
        app(StockService::class)->hold($other, $balance, 1000, 'order-1', now()->addMinute());
    }

    public function test_database_rejects_a_balance_associating_different_organizations(): void
    {
        [$organization, , $warehouse] = $this->balance();
        [, , , $foreignItem] = $this->balance();
        $this->expectException(QueryException::class);
        DB::table('stock_balances')->insert([
            'organization_id' => $organization, 'warehouse_id' => $warehouse, 'inventory_item_id' => $foreignItem,
        ]);
    }

    public function test_stock_transfer_moves_quantity_between_warehouses(): void
    {
        [$organization, $source, $destination, $actor] =
            $this->transferFixture();

        $service = app(
            \App\Modules\Inventory\Services\StockTransferService::class
        );

        $service->transfer(
            $organization, $source, $destination,
            2000, 'transfer-test-1', $actor
        );

        $this->assertDatabaseHas('stock_balances', [
            'id' => $source,
            'on_hand_milli' => 3000,
            'reserved_milli' => 0,
        ]);

        $this->assertDatabaseHas('stock_balances', [
            'id' => $destination,
            'on_hand_milli' => 2000,
            'reserved_milli' => 0,
        ]);
    }

    public function test_stock_transfer_retry_does_not_duplicate_movements(): void
    {
        [$organization, $source, $destination, $actor] =
            $this->transferFixture();

        $service = app(
            \App\Modules\Inventory\Services\StockTransferService::class
        );

        for ($i = 0; $i < 2; $i++) {
            $service->transfer(
                $organization, $source, $destination,
                1000, 'transfer-retry', $actor
            );
        }

        $this->assertDatabaseHas('stock_balances', [
            'id' => $source,
            'on_hand_milli' => 4000,
        ]);

        $this->assertDatabaseHas('stock_balances', [
            'id' => $destination,
            'on_hand_milli' => 1000,
        ]);

        $this->assertSame(
            2,
            DB::table('stock_movements')
                ->whereIn('stock_balance_id', [$source, $destination])
                ->whereIn('request_key', [
                    'transfer:transfer-retry:out',
                    'transfer:transfer-retry:in',
                ])
                ->count()
        );
    }

    public function test_stock_transfer_cannot_move_reserved_stock(): void
    {
        [$organization, $source, $destination, $actor] =
            $this->transferFixture();

        app(StockService::class)->hold(
            $organization, $source, 4000,
            'transfer-hold', now()->addMinutes(5)
        );

        try {
            app(
                \App\Modules\Inventory\Services\StockTransferService::class
            )->transfer(
                $organization, $source, $destination,
                2000, 'reserved-transfer', $actor
            );

            $this->fail('Reserved stock was transferred.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('stock_balances', [
                'id' => $source,
                'on_hand_milli' => 5000,
                'reserved_milli' => 4000,
            ]);

            $this->assertDatabaseHas('stock_balances', [
                'id' => $destination,
                'on_hand_milli' => 0,
            ]);

            $this->assertDatabaseMissing('stock_movements', [
                'request_key' => 'transfer:reserved-transfer:out',
            ]);
        }
    }

    public function test_stock_transfer_rejects_cross_organization_balance(): void
    {
        [$organization, $source, , $actor] =
            $this->transferFixture();

        [, $foreignBalance] = $this->balance();

        $this->expectException(
            \Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class
        );

        app(
            \App\Modules\Inventory\Services\StockTransferService::class
        )->transfer(
            $organization, $source, $foreignBalance,
            1000, 'foreign-transfer', $actor
        );
    }

    private function transferFixture(): array
    {
        [$organization, $source, , $item] = $this->balance();

        $actor = $this->createTestUser()->id;

        $warehouse = DB::table('warehouses')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'organization_id' => $organization,
            'code' => 'TRANSFER-'.Str::ulid(),
            'name_ar' => 'Destination',
            'name_en' => 'Destination warehouse',
            'is_active' => true,
        ]);

        $destination = DB::table('stock_balances')->insertGetId([
            'organization_id' => $organization,
            'warehouse_id' => $warehouse,
            'inventory_item_id' => $item,
            'on_hand_milli' => 0,
            'reserved_milli' => 0,
        ]);

        app(StockService::class)->adjust(
            $organization, $source, 5000,
            'transfer-opening', 'Opening balance', $actor
        );

        return [$organization, $source, $destination, $actor];
    }


    public function test_procurement_request_requires_approval(): void
    {
        [$organization, $balance, $warehouse, $item] = $this->balance();

        $actor = (int) DB::table('users')->insertGetId([
            'public_id' => (string) \Illuminate\Support\Str::ulid(),
            'name' => 'Procurement Requester',
            'email' => 'procurement-'.Str::ulid().'@example.test',
            'password' => bcrypt('TestingPassword123!'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $variant = DB::table('inventory_items')
            ->where('id', $item)
            ->value('product_variant_id');

        $service = app(
            \App\Modules\Procurement\Services\PurchaseRequestService::class
        );

        $result = $service->create($organization, $actor, [
            'lines' => [
                [
                    'product_variant_id' => $variant,
                    'quantity_milli' => 10000,
                ],
            ],
        ]);

        $publicId = $result['request']->public_id;

        $this->assertSame('draft', $result['request']->status);
        $this->assertCount(1, $result['lines']);

        $result = $service->submit(
            $organization, $publicId, $actor
        );

        $this->assertSame(
            'submitted', $result['request']->status
        );

        try {
            $service->decide(
                $organization, $publicId, $actor, 'approved'
            );

            $this->fail('Self-approval must be rejected.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey(
                'decision', $exception->errors()
            );
        }

        $this->assertDatabaseHas('purchase_requests', [
            'public_id' => $publicId,
            'status' => 'submitted',
        ]);
    }

    public function test_procurement_invalid_quantity_is_rejected(): void
    {
        [$organization, $balance, $warehouse, $item] = $this->balance();

        $variant = DB::table('inventory_items')
            ->where('id', $item)
            ->value('product_variant_id');

        $service = app(
            \App\Modules\Procurement\Services\PurchaseRequestService::class
        );

        $before = DB::table('purchase_requests')->count();

        try {
            $service->create($organization, 1, [
                'lines' => [
                    [
                        'product_variant_id' => $variant,
                        'quantity_milli' => 0,
                    ],
                ],
            ]);

            $this->fail('Zero quantity must be rejected.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey(
                'lines.0.quantity_milli',
                $exception->errors()
            );
        }

        $this->assertSame(
            $before,
            DB::table('purchase_requests')->count()
        );
    }

    public function test_procurement_request_is_organization_scoped(): void
    {
        [$organization] = $this->balance();

        $service = app(
            \App\Modules\Procurement\Services\PurchaseRequestService::class
        );

        $this->expectException(
            \Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class
        );

        $service->show(
            $organization,
            (string) Str::ulid()
        );
    }

    public function test_procurement_order_rejects_invalid_payload(): void
    {
        [$organization] = $this->balance();

        $service = app(
            \App\Modules\Procurement\Services\PurchaseOrderService::class
        );

        $before = DB::table('purchase_orders')->count();

        try {
            $service->create($organization, 1, []);

            $this->fail('Empty order must be rejected.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey(
                'purchase_request_public_id',
                $exception->errors()
            );

            $this->assertArrayHasKey(
                'lines',
                $exception->errors()
            );
        }

        $this->assertSame(
            $before,
            DB::table('purchase_orders')->count()
        );
    }

    public function test_procurement_receipt_rejects_invalid_payload(): void
    {
        [$organization] = $this->balance();

        $service = app(
            \App\Modules\Procurement\Services\GoodsReceiptService::class
        );

        $before = DB::table('goods_receipts')->count();

        try {
            $service->receive($organization, 1, []);

            $this->fail('Empty receipt must be rejected.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey(
                'purchase_order_public_id',
                $exception->errors()
            );

            $this->assertArrayHasKey(
                'lines',
                $exception->errors()
            );
        }

        $this->assertSame(
            $before,
            DB::table('goods_receipts')->count()
        );
    }


    public function test_advanced_inventory_can_create_warehouse_location(): void
    {
        [$organization, $balance, $warehouse] = $this->balance();

        $service = app(
            \App\Modules\Inventory\Services\WarehouseLocationService::class
        );

        $location = $service->create(
            $organization,
            $warehouse,
            [
                'code' => 'A-01',
                'name_ar' => 'Location AR',
                'name_en' => 'Location EN',
                'zone' => 'A',
                'rack' => '01',
            ]
        );

        $this->assertDatabaseHas('warehouse_locations', [
            'id' => $location->id,
            'warehouse_id' => $warehouse,
            'code' => 'A-01',
            'is_active' => true,
        ]);
    }

    public function test_advanced_inventory_rejects_duplicate_location_code(): void
    {
        [$organization, $balance, $warehouse] = $this->balance();

        $service = app(
            \App\Modules\Inventory\Services\WarehouseLocationService::class
        );

        $payload = [
            'code' => 'A-01',
            'name_ar' => 'Location AR',
            'name_en' => 'Location EN',
        ];

        $service->create($organization, $warehouse, $payload);

        $this->expectException(
            \Illuminate\Validation\ValidationException::class
        );

        $service->create($organization, $warehouse, $payload);
    }

    public function test_advanced_inventory_location_is_organization_scoped(): void
    {
        [$organization, $balance, $warehouse] = $this->balance();
        [$otherOrganization] = $this->balance();

        $this->assertNotEquals($organization, $otherOrganization);

        $service = app(
            \App\Modules\Inventory\Services\WarehouseLocationService::class
        );

        $this->expectException(
            \Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class
        );

        $service->index($otherOrganization, $warehouse);
    }

    public function test_advanced_inventory_can_deactivate_location(): void
    {
        [$organization, $balance, $warehouse] = $this->balance();

        $service = app(
            \App\Modules\Inventory\Services\WarehouseLocationService::class
        );

        $location = $service->create(
            $organization,
            $warehouse,
            [
                'code' => 'B-01',
                'name_ar' => 'Location AR',
                'name_en' => 'Location EN',
            ]
        );

        $service->setActive(
            $organization,
            $warehouse,
            $location->public_id,
            false
        );

        $this->assertDatabaseHas('warehouse_locations', [
            'id' => $location->id,
            'is_active' => false,
        ]);
    }

    public function test_advanced_inventory_issue_and_return_update_stock(): void
    {
        [$organization, $balance, $warehouse] = $this->balance();

        $requester = $this->createTestUser();
        $approver = $this->createTestUser();

        $stock = app(
            \App\Modules\Inventory\Services\StockService::class
        );

        $documents = app(
            \App\Modules\Inventory\Services\InventoryDocumentService::class
        );

        $posting = app(
            \App\Modules\Inventory\Services\AdvancedInventoryService::class
        );

        $before = (int) DB::table('stock_balances')
            ->where('id', $balance)
            ->value('on_hand_milli');

        $stock->adjust(
            $organization,
            $balance,
            5000,
            'test:initial-stock',
            'Initial test stock',
            $requester->id
        );

        $issue = $documents->createIssue(
            $organization,
            $requester->id,
            [
                'warehouse_id' => $warehouse,
                'request_key' => 'test-material-issue',
                'purpose' => 'Agricultural operations',
                'lines' => [
                    [
                        'stock_balance_id' => $balance,
                        'quantity_milli' => 2000,
                    ],
                ],
            ]
        );

        $issueId = $issue['document']->public_id;

        $posting->postIssue(
            $organization,
            $issueId,
            $approver->id
        );

        $this->assertDatabaseHas('stock_balances', [
            'id' => $balance,
            'on_hand_milli' => $before + 3000,
        ]);

        $posting->postIssue(
            $organization,
            $issueId,
            $approver->id
        );

        $this->assertDatabaseHas('stock_balances', [
            'id' => $balance,
            'on_hand_milli' => $before + 3000,
        ]);

        $issueDetails = $documents->show(
            $organization,
            'issues',
            $issueId
        );

        $line = $issueDetails['lines']->first();

        $return = $documents->createReturn(
            $organization,
            $requester->id,
            [
                'material_issue_public_id' => $issueId,
                'request_key' => 'test-material-return',
                'lines' => [
                    [
                        'material_issue_line_id' => $line->id,
                        'quantity_milli' => 1000,
                        'condition' => 'good',
                    ],
                ],
            ]
        );

        $posting->postReturn(
            $organization,
            $return['document']->public_id,
            $approver->id
        );

        $this->assertDatabaseHas('stock_balances', [
            'id' => $balance,
            'on_hand_milli' => $before + 4000,
        ]);

        $this->assertDatabaseHas('material_issue_lines', [
            'id' => $line->id,
            'returned_milli' => 1000,
        ]);
    }

    private function catalog(string $status = 'published', bool $active = true): array
    {
        $slug = strtolower((string) Str::ulid());
        $category = DB::table('product_categories')->insertGetId([
            'public_id' => (string) Str::ulid(), 'slug' => 'category-'.$slug, 'name_ar' => 'نباتات', 'name_en' => 'Plants',
        ]);
        $product = DB::table('products')->insertGetId([
            'public_id' => (string) Str::ulid(), 'product_category_id' => $category, 'slug' => $slug,
            'name_ar' => 'نبتة', 'name_en' => 'Plant '.$slug, 'status' => $status,
        ]);
        $unit = DB::table('units')->insertGetId([
            'code' => $slug, 'name_ar' => 'قطعة', 'name_en' => 'piece', 'symbol' => 'pc', 'dimension' => 'count',
        ]);
        $sku = 'SKU-'.$slug;
        $variant = DB::table('product_variants')->insertGetId([
            'public_id' => (string) Str::ulid(), 'product_id' => $product, 'unit_id' => $unit,
            'sku' => $sku, 'name_ar' => 'صغير', 'name_en' => 'Small', 'is_active' => $active,
        ]);

        return compact('slug', 'sku', 'variant');
    }

    private function balance(?int $organization = null): array
    {
        $organization ??= $this->createTestOrganization()->id;
        $warehouse = DB::table('warehouses')->insertGetId([
            'public_id' => (string) Str::ulid(), 'organization_id' => $organization, 'code' => 'MAIN-'.Str::ulid(),
            'name_ar' => 'المستودع الرئيسي', 'name_en' => 'Main warehouse',
        ]);
        $item = DB::table('inventory_items')->insertGetId([
            'public_id' => (string) Str::ulid(), 'organization_id' => $organization, 'product_variant_id' => $this->catalog()['variant'],
        ]);
        $balance = DB::table('stock_balances')->insertGetId([
            'organization_id' => $organization, 'warehouse_id' => $warehouse, 'inventory_item_id' => $item,
        ]);

        return [$organization, $balance, $warehouse, $item];
    }
}
