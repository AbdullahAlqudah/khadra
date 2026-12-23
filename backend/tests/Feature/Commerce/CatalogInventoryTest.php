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
    use \Tests\Support\ReadsAcceptanceReports;

    public function test_procurement_approval_partial_receipts_and_replay_are_scope_safe(): void
    {
        $acceptanceBefore = $this->acceptanceReport('supply');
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

        $plan = app(
            \App\Modules\Procurement\Services\ProcurementPlanningService::class
        )->plan($organizationId, [
            'warehouse_id' => $warehouse,
            'product_variant_id' => $variant,
            'trigger_milli' => 3000,
            'target_milli' => 5000,
        ]);

        $this->assertSame(1250, $plan['stock']['eligible_milli']);
        $this->assertSame(1000, $plan['incoming_milli']);
        $this->assertSame(2250, $plan['projected_milli']);
        $this->assertSame(2750, $plan['recommended_milli']);
        $this->assertTrue($plan['can_create_draft']);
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

        $acceptanceAfter = $this->acceptanceReport('supply');
        $this->assertAcceptanceDelta($acceptanceBefore, $acceptanceAfter, 'metrics', 'purchase_requests', 1);
        $this->assertAcceptanceDelta($acceptanceBefore, $acceptanceAfter, 'metrics', 'purchase_orders', 1);
        $this->assertAcceptanceDelta($acceptanceBefore, $acceptanceAfter, 'metrics', 'goods_receipts', 2);
        $this->assertAcceptanceDelta($acceptanceBefore, $acceptanceAfter, 'queues', 'purchase_orders_open', 0);

        $performance = $this->getJson("{$base}/supplier-performance?days=30")
            ->assertOk()
            ->json('data.data');

        $this->assertCount(1, $performance);
        $this->assertSame(1, (int) $performance[0]['issued_orders']);
        $this->assertSame(1, (int) $performance[0]['completed_orders']);
        $this->assertSame(2, (int) $performance[0]['receipt_lines']);
        $this->assertSame(1, (int) $performance[0]['rejected_lines']);

        $this->getJson("/api/v1/admin/procurement/organizations/{$foreign->public_id}/supplier-performance")
            ->assertOk()
            ->assertJsonCount(0, 'data.data');
        $payable = DB::table('procurement_payables')->where('organization_id', $organizationId)
            ->where('purchase_order_id', DB::table('purchase_orders')->where('public_id', $orderId)->value('id'))->sole();
        $this->assertSame(2813, (int) $payable->accepted_amount_minor);
        $this->assertSame(0, (int) $payable->paid_amount_minor);
        $claimService = app(
            \App\Modules\Procurement\Services\ProcurementQualityClaimService::class
        );

        $claimLine = DB::table('goods_receipt_lines as l')
            ->join('goods_receipts as r', 'r.id', '=', 'l.goods_receipt_id')
            ->where('r.public_id', $receiptId)
            ->where('l.rejected_milli', '>', 0)
            ->value('l.id');

        $claims = $this->getJson("{$base}/quality-claims?status=unclaimed")
            ->assertOk();

        $this->assertCount(1, $claims->json('data.data'));

        $claimFields = [
            'receipt_line_id' => $claimLine,
            'notes' => 'Rejected damaged goods',
        ];

        $this->postJson(
            "/api/v1/admin/procurement/organizations/{$foreign->public_id}/quality-claims",
            $claimFields
        )->assertNotFound();

        $claimId = $this->postJson(
            "{$base}/quality-claims",
            $claimFields
        )->assertCreated()->json('data.public_id');

        $this->postJson("{$base}/quality-claims", $claimFields)
            ->assertCreated()->assertJsonPath('data.public_id', $claimId);

        $this->getJson("{$base}/quality-claims?status=unclaimed")
            ->assertOk()->assertJsonCount(0, 'data.data');

        $this->assertDatabaseHas('procurement_quality_claims', [
            'public_id' => $claimId,
            'quantity_milli' => 250,
            'status' => 'open',
        ]);

        $this->assertSame(
            1,
            $claimService->supplierClaims(
                $profile, $orderId, 1
            )->total()
        );

        $supplierActor = $this->createTestUser();

        try {
            $claimService->respond(
                $profile + 999999,
                $supplierActor->id,
                $orderId,
                $claimId,
                [
                    'decision' => 'acknowledged',
                    'notes' => 'Wrong supplier',
                ]
            );

            $this->fail('Foreign supplier was allowed to respond.');
        } catch (NotFoundHttpException) {
            $this->assertTrue(true);
        }

        $response = [
            'decision' => 'acknowledged',
            'notes' => 'Damaged goods acknowledged',
        ];

        $claimService->respond(
            $profile, $supplierActor->id, $orderId, $claimId, $response
        );

        $claimService->respond(
            $profile, $supplierActor->id, $orderId, $claimId, $response
        );

        $resolution = [
            'resolution' => 'returned',
            'return_reference' => 'RETURN-TEST-001',
            'notes' => 'Physical return documented',
        ];

        $this->postJson(
            "{$base}/quality-claims/{$claimId}/close",
            $resolution
        )->assertUnprocessable();

        $claimReviewer = $this->createTestUser();

        $closed = $claimService->close(
            $organizationId, $claimReviewer->id, $claimId, $resolution
        );

        $this->assertSame('closed', $closed->status);
        $this->assertSame('returned', $closed->resolution);

        $claimService->close(
            $organizationId, $claimReviewer->id, $claimId, $resolution
        );

        $this->assertSame(
            3,
            DB::table('procurement_quality_claim_events')
                ->where('claim_id', $closed->id)->count()
        );

        $this->assertDatabaseHas('stock_balances', [
            'id' => $first,
            'on_hand_milli' => 2250,
        ]);

        $this->assertDatabaseHas('procurement_payables', [
            'id' => $payable->id,
            'accepted_amount_minor' => 2813,
            'paid_amount_minor' => 0,
            'outstanding_amount_minor' => 2813,
        ]);

        $operations = app(
            \App\Modules\Procurement\Services\ProcurementOperationsService::class
        );

        $operationsReport = $operations->overview($organizationId, true);

        $this->assertSame(
            0,
            $operationsReport['counts']['open_quality_claims']
        );

        $this->assertSame(
            0,
            $operationsReport['counts']['unclaimed_rejections']
        );

        $this->assertSame(
            0,
            $operations->queue(
                $foreignOrganization,
                'open_quality_claims',
                1
            )->total()
        );

        $this->assertSame(2813, (int) $payable->outstanding_amount_minor);
        $payments = app(\App\Modules\Procurement\Services\ProcurementPaymentService::class);
        $review = app(\App\Modules\Procurement\Services\ProcurementPaymentReviewService::class);
        $fields = ['amount_minor' => 1000, 'payment_channel' => 'direct', 'request_key' => 'acceptance-payment', 'external_reference' => 'TEST-ONLY'];
        $payment = $payments->submit($organizationId, $actor->id, $payable->public_id, $fields);
        $this->assertSame('pending_review', $payment['status']);

        $control = app(
            \App\Modules\Finance\Services\FinancialControlService::class
        );

        $financialReport = $control->procurement(
            $organization->public_id,
            'JOD',
            'pending',
            1
        );

        $financialRow = $financialReport['summary']->sole();

        $this->assertSame('2813', $financialRow->outstanding_minor);
        $this->assertSame('1000', $financialRow->pending_minor);
        $this->assertSame('0', $financialRow->confirmed_paid_minor);
        $this->assertSame(0, (int) $financialRow->exception_count);
        $this->assertSame(1, $financialReport['records']->total());

        $this->assertSame(
            $orderId,
            $financialReport['records']->items()[0]->order_public_id
        );

        $this->assertSame(
            0,
            $control->procurement(
                $foreign->public_id,
                'JOD',
                'all',
                1
            )['records']->total()
        );

        $paymentQueue = app(
            \App\Modules\Procurement\Services\ProcurementOperationsService::class
        )->queue(
            $organizationId,
            'pending_payments',
            1,
            true
        );

        $this->assertSame(1, $paymentQueue->total());
        $this->assertSame(
            $orderId,
            $paymentQueue->items()[0]->target_public_id
        );
        $this->assertSame($payment['public_id'], $payments->submit($organizationId, $actor->id, $payable->public_id, $fields)['public_id']);
        $this->assertSame(1, DB::table('procurement_payment_records')->where('procurement_payable_id', $payable->id)->count());
        try {
            $payments->submit($organizationId, $actor->id, $payable->public_id, [...$fields, 'request_key' => 'excess-payment', 'amount_minor' => 1814]);
            $this->fail('Overpayment was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('procurement_payment', $exception->errors());
        }
        try {
            $review->reject($organizationId, $actor->id, $payable->public_id, $payment['public_id'], ['review_notes' => 'Test rejection']);
            $this->fail('Self review was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment', $exception->errors());
        }
        $reviewer = $this->createTestUser();
        $rejected = $review->reject($organizationId, $reviewer->id, $payable->public_id, $payment['public_id'], ['review_notes' => 'Test rejection']);
        $this->assertSame('rejected', $rejected['status']);
        $this->assertDatabaseHas('procurement_payables', ['id' => $payable->id, 'paid_amount_minor' => 0, 'outstanding_amount_minor' => 2813]);
        $external = $payments->submit(
            $organizationId,
            $actor->id,
            $payable->public_id,
            [...$fields,
                'request_key' => 'external-confirmation',
                'external_reference' => 'TEST-EXT',
            ]
        );

        $confirmFields = [
            'review_notes' => 'Verified external test payment',
            'evidence_verified' => true,
        ];

        $confirmUrl = "{$base}/payables/{$payable->public_id}/payments/{$external['public_id']}/confirm-external";

        $this->postJson($confirmUrl, $confirmFields)
            ->assertUnprocessable();

        $this->getJson("{$base}/payment-review-queue")
            ->assertOk()
            ->assertJsonPath('data.data.0.public_id', $external['public_id'])
            ->assertJsonPath('data.data.0.can_review', false);

        $confirmed = $review->confirmExternal(
            $organizationId,
            $reviewer->id,
            $payable->public_id,
            $external['public_id'],
            $confirmFields
        );

        $this->assertSame('confirmed', $confirmed['status']);

        $replay = $review->confirmExternal(
            $organizationId,
            $reviewer->id,
            $payable->public_id,
            $external['public_id'],
            $confirmFields
        );

        $this->assertSame($confirmed['public_id'], $replay['public_id']);

        $this->assertDatabaseHas('procurement_payables', [
            'id' => $payable->id,
            'paid_amount_minor' => 1000,
            'outstanding_amount_minor' => 1813,
            'status' => 'partially_paid',
        ]);

        $duplicate = $payments->submit(
            $organizationId,
            $actor->id,
            $payable->public_id,
            [...$fields,
                'amount_minor' => 200,
                'request_key' => 'duplicate-external',
                'external_reference' => 'test-ext',
            ]
        );

        try {
            $review->confirmExternal(
                $organizationId,
                $reviewer->id,
                $payable->public_id,
                $duplicate['public_id'],
                $confirmFields
            );

            $this->fail('Duplicate external payment was confirmed.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment', $exception->errors());
        }

        $review->reject(
            $organizationId,
            $reviewer->id,
            $payable->public_id,
            $duplicate['public_id'],
            ['review_notes' => 'Duplicate payment reference']
        );

        $platform = $payments->submit(
            $organizationId,
            $actor->id,
            $payable->public_id,
            [...$fields,
                'amount_minor' => 200,
                'payment_channel' => 'platform',
                'request_key' => 'platform-protection',
                'external_reference' => null,
            ]
        );

        try {
            $review->confirmExternal(
                $organizationId,
                $reviewer->id,
                $payable->public_id,
                $platform['public_id'],
                $confirmFields
            );

            $this->fail('Platform payment confirmation was allowed.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment', $exception->errors());
        }

        $review->reject(
            $organizationId,
            $reviewer->id,
            $payable->public_id,
            $platform['public_id'],
            ['review_notes' => 'Platform execution is disabled']
        );

        $final = $payments->submit(
            $organizationId,
            $actor->id,
            $payable->public_id,
            [...$fields,
                'amount_minor' => 1813,
                'request_key' => 'final-external-payment',
                'external_reference' => 'TEST-FINAL',
            ]
        );

        $review->confirmExternal(
            $organizationId,
            $reviewer->id,
            $payable->public_id,
            $final['public_id'],
            $confirmFields
        );

        $this->assertDatabaseHas('procurement_payables', [
            'id' => $payable->id,
            'paid_amount_minor' => 2813,
            'outstanding_amount_minor' => 0,
            'status' => 'paid',
        ]);

        $audit = app(
            \App\Modules\Procurement\Services\ProcurementFinancialReconciliation::class
        )->audit($organizationId);

        $this->assertTrue($audit['healthy']);
        $this->assertFalse($audit['financial_posting_enabled']);

        $this->getJson("{$base}/payables/{$payable->public_id}")->assertOk()->assertJsonPath('data.financial_posting_enabled', false);
        $this->getJson("/api/v1/admin/procurement/organizations/{$foreign->public_id}/payables/{$payable->public_id}")->assertNotFound();

    }


    public function test_replenishment_uses_eligible_stock_and_blocks_duplicate_drafts(): void
    {
        [$organization, $balance, $warehouse, $item] = $this->balance();

        [, , $foreignWarehouse] = $this->balance();

        $actor = $this->createTestUser();

        $variant = DB::table('inventory_items')
            ->where('id', $item)
            ->value('product_variant_id');

        app(StockService::class)->adjust(
            $organization,
            $balance,
            1500,
            'replenishment-opening',
            'Opening stock',
            $actor->id
        );

        foreach ([
            [500, now()->subDay()->toDateString()],
            [1000, now()->addDays(30)->toDateString()],
        ] as [$amount, $expiry]) {
            DB::table('stock_batches')->insert([
                'public_id' => (string) Str::ulid(),
                'stock_balance_id' => $balance,
                'batch_number' => (string) Str::ulid(),
                'expires_at' => $expiry,
                'quantity_milli' => $amount,
                'status' => 'available',
            ]);
        }

        $service = app(
            \App\Modules\Procurement\Services\ProcurementPlanningService::class
        );

        $fields = [
            'warehouse_id' => $warehouse,
            'product_variant_id' => $variant,
            'trigger_milli' => 2000,
            'target_milli' => 5000,
        ];

        $plan = $service->plan($organization, $fields);

        $this->assertSame(1000, $plan['stock']['eligible_milli']);
        $this->assertSame(500, $plan['stock']['expired_milli']);
        $this->assertSame(4000, $plan['recommended_milli']);
        $this->assertTrue($plan['can_create_draft']);

        try {
            $service->createDraft(
                $organization,
                $actor->id,
                [...$fields, 'expected_quantity_milli' => 3999]
            );

            $this->fail('Stale replenishment quantity was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('replenishment', $exception->errors());
        }

        $draft = $service->createDraft(
            $organization,
            $actor->id,
            [...$fields, 'expected_quantity_milli' => 4000]
        );

        $this->assertSame('draft', $draft['request']->status);
        $this->assertSame(4000, (int) $draft['lines'][0]->quantity_milli);

        $next = $service->plan($organization, $fields);

        $this->assertFalse($next['can_create_draft']);
        $this->assertSame(4000, $next['open_requests_milli']);

        try {
            $service->createDraft(
                $organization,
                $actor->id,
                [...$fields, 'expected_quantity_milli' => 4000]
            );

            $this->fail('Duplicate replenishment request was created.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('replenishment', $exception->errors());
        }

        $this->assertSame(
            1,
            DB::table('purchase_requests')
                ->where('organization_id', $organization)
                ->count()
        );

        $this->assertDatabaseHas('stock_balances', [
            'id' => $balance,
            'on_hand_milli' => 1500,
        ]);

        $this->expectException(NotFoundHttpException::class);

        $service->plan(
            $organization,
            [...$fields, 'warehouse_id' => $foreignWarehouse]
        );
    }

    public function test_reorder_policy_versions_and_warehouse_bound_replenishment(): void
    {
        [$organization, , $warehouse, $item] = $this->balance();
        [, , $otherWarehouse] = $this->balance($organization);
        [$foreignOrganization, , $foreignWarehouse] = $this->balance();

        $actor = $this->createTestUser();
        $reviewer = $this->createTestUser();

        $variant = DB::table('inventory_items')
            ->where('id', $item)->value('product_variant_id');

        $policies = app(
            \App\Modules\Procurement\Services\ProcurementReorderPolicyService::class
        );

        $planning = app(
            \App\Modules\Procurement\Services\ProcurementPlanningService::class
        );

        $fields = [
            'warehouse_id' => $warehouse,
            'product_variant_id' => $variant,
            'trigger_milli' => 1000,
            'target_milli' => 5000,
        ];

        $first = $policies->save(
            $organization,
            $actor->id,
            [...$fields, 'is_active' => true]
        );

        $this->assertSame(1, (int) $first->version);

        try {
            $policies->save(
                $organization, $actor->id,
                [...$fields, 'is_active' => true]
            );

            $this->fail('Duplicate policy creation was allowed.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('policy', $exception->errors());
        }

        $second = $policies->save(
            $organization,
            $actor->id,
            [
                ...$fields,
                'target_milli' => 6000,
                'is_active' => true,
                'expected_version' => 1,
            ]
        );

        $this->assertSame($first->public_id, $second->public_id);
        $this->assertSame(2, (int) $second->version);
        $this->assertSame(1, $policies->index($organization, 1)->total());
        $this->assertSame(0, $policies->index($foreignOrganization, 1)->total());

        try {
            $planning->plan($organization, [
                ...$fields,
                'policy_public_id' => $first->public_id,
                'policy_version' => 1,
            ]);

            $this->fail('Stale policy accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('policy', $exception->errors());
        }

        try {
            $policies->save($organization, $actor->id, [
                ...$fields,
                'warehouse_id' => $foreignWarehouse,
                'is_active' => true,
            ]);

            $this->fail('Cross-organization warehouse accepted.');
        } catch (NotFoundHttpException) {
            $this->assertTrue(true);
        }

        $current = [
            ...$fields,
            'target_milli' => 6000,
            'policy_public_id' => $second->public_id,
            'policy_version' => 2,
        ];

        $plan = $planning->plan($organization, $current);
        $this->assertSame(6000, $plan['recommended_milli']);

        $draft = $planning->createDraft(
            $organization,
            $actor->id,
            [...$current, 'expected_quantity_milli' => 6000]
        );

        $this->assertSame(
            $warehouse,
            (int) $draft['replenishment_origin']->warehouse_id
        );

        $this->assertSame(
            2,
            (int) $draft['replenishment_origin']->policy_version
        );

        $this->assertFalse(
            $planning->plan($organization, $current)['can_create_draft']
        );

        $otherPlan = $planning->plan($organization, [
            ...$fields,
            'warehouse_id' => $otherWarehouse,
        ]);

        $this->assertSame(0, $otherPlan['open_requests_milli']);
        $this->assertTrue($otherPlan['can_create_draft']);

        $requestService = app(
            \App\Modules\Procurement\Services\PurchaseRequestService::class
        );

        $requestId = $draft['request']->public_id;

        $requestService->submit(
            $organization, $requestId, $actor->id
        );

        $requestService->decide(
            $organization, $requestId, $reviewer->id, 'approved'
        );

        try {
            app(\App\Modules\Procurement\Services\PurchaseOrderService::class)
                ->create($organization, $actor->id, [
                    'purchase_request_public_id' => $requestId,
                    'supplier_profile_id' => 1,
                    'warehouse_id' => $otherWarehouse,
                    'currency_id' => 1,
                    'request_key' => 'wrong-replenishment-warehouse',
                    'lines' => [[
                        'purchase_request_line_id' => $draft['lines'][0]->id,
                        'quantity_milli' => 6000,
                        'unit_price' => '1.000',
                    ]],
                ]);

            $this->fail('Wrong warehouse accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('warehouse_id', $exception->errors());
        }

        $disabled = $policies->save($organization, $actor->id, [
            ...$fields,
            'target_milli' => 6000,
            'expected_version' => 2,
            'is_active' => false,
        ]);

        $this->assertFalse((bool) $disabled->is_active);
        $this->assertSame(3, (int) $disabled->version);

        $history = $requestService->show($organization, $requestId);

        $this->assertSame(2, (int) $history['replenishment_origin']->policy_version);
        $this->assertSame(6000, (int) $history['replenishment_origin']->target_milli);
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
        $acceptanceBefore = $this->acceptanceReport('commerce');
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

        $acceptanceAfter = $this->acceptanceReport('commerce');
        $this->assertAcceptanceDelta($acceptanceBefore, $acceptanceAfter, 'metrics', 'orders_created', 2);
        $this->assertAcceptanceDelta($acceptanceBefore, $acceptanceAfter, 'metrics', 'shipments_dispatched', 1);
        $this->assertAcceptanceDelta($acceptanceBefore, $acceptanceAfter, 'metrics', 'receipts_confirmed', 1);
        $this->assertAcceptanceDelta($acceptanceBefore, $acceptanceAfter, 'metrics', 'return_requests', 2);
        $this->assertAcceptanceDelta($acceptanceBefore, $acceptanceAfter, 'metrics', 'recorded_refunds', 2);
        $this->assertAcceptanceDelta($acceptanceBefore, $acceptanceAfter, 'queues', 'open_returns', 0);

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

    public function test_warranty_coverage_claim_audit_and_independent_review(): void
    {
        [$organization, $balance] = $this->balance();
        $customerUser = $this->createTestUser();
        $reviewer = $this->createTestUser();
        $other = $this->createTestUser();
        $customer = $this->createTestCustomer(['customer_type' => 'individual', 'user_id' => $customerUser->id]);
        $partner = $this->createTestPartner(['partner_type' => 'organization', 'organization_id' => $organization]);
        $activity = \App\Modules\Partners\Models\Activity::query()->where('code', 'marketplace_seller')->first()
            ?? $this->createTestActivity('marketplace_seller');
        $approved = $this->createTestPartnerActivity($partner, $activity);
        DB::table('currencies')->upsert([[
            'code' => 'JOD', 'name_ar' => 'دينار أردني', 'name_en' => 'Jordanian dinar',
            'symbol' => 'JD', 'decimal_places' => 3, 'is_active' => true,
        ]], ['code'], ['is_active']);
        $currency = DB::table('currencies')->where('code', 'JOD')->value('id');
        $stock = app(StockService::class);
        $stock->adjust($organization, $balance, 1000, 'warranty-fixture', 'Warranty test stock', $reviewer->id);
        $hold = $stock->hold($organization, $balance, 1000, 'warranty-order', now()->addMinutes(10));
        $stock->consume($organization, $balance, $hold->public_id);
        $listing = DB::table('seller_listings')->insertGetId([
            'public_id' => (string) Str::ulid(), 'partner_activity_id' => $approved->id,
            'stock_balance_id' => $balance, 'currency_id' => $currency, 'unit_price_minor' => 1200,
        ]);
        $orderReference = (string) Str::ulid();
        $order = DB::table('marketplace_orders')->insertGetId([
            'public_id' => $orderReference, 'customer_id' => $customer->id, 'placed_by_user_id' => $customerUser->id,
            'currency_id' => $currency, 'request_key' => 'warranty-order', 'status' => 'paid',
            'total_minor' => 1200, 'expires_at' => now()->addMinutes(10),
        ]);
        $line = DB::table('marketplace_order_lines')->insertGetId([
            'marketplace_order_id' => $order, 'seller_listing_id' => $listing,
            'stock_reservation_id' => DB::table('stock_reservations')->where('public_id', $hold->public_id)->value('id'),
            'sku' => 'WARRANTY-TEST', 'name_ar' => 'نبتة', 'name_en' => 'Plant',
            'unit_price_minor' => 1200, 'quantity' => 1,
        ]);
        $coverage = app(\App\Modules\Quality\Services\WarrantyCoverageService::class);
        $warranties = app(\App\Modules\Quality\Services\WarrantyService::class);
        $this->assertSame([], $coverage->options($orderReference));
        DB::table('marketplace_shipments')->insert([
            'public_id' => (string) Str::ulid(), 'marketplace_order_id' => $order, 'partner_activity_id' => $approved->id,
            'dispatched_by' => $reviewer->id, 'received_by' => $customerUser->id,
            'carrier' => 'Test carrier', 'tracking_code' => 'test', 'dispatched_at' => now()->subDay(), 'delivered_at' => now(),
        ]);
        $this->assertSame($line, (int) $coverage->options($orderReference)[0]->line_id);
        $warranty = $warranties->issue($reviewer->id, [
            'marketplace_order_line_id' => $line, 'terms' => 'Test coverage',
            'starts_on' => today()->toDateString(), 'ends_on' => today()->addYear()->toDateString(),
        ]);
        $this->assertSame([], $coverage->options($orderReference));
        $this->assertSame(1, (int) $warranties->mine($customerUser->id)->items()[0]->claim_available);
        $this->assertSame(0, $warranties->mine($other->id)->total());
        $input = [
            'warranty' => $warranty->public_id, 'description' => 'Test issue',
            'request_key' => (string) Str::uuid(),
        ];
        $claim = $warranties->claim($customerUser->id, $input);
        $this->assertSame($claim->public_id, $warranties->claim($customerUser->id, $input)->public_id);
        $this->assertSame(0, (int) $warranties->mine($customerUser->id)->items()[0]->claim_available);
        $decision = ['status' => 'under_review', 'notes' => 'Review started', 'expected_status' => 'submitted'];
        try {
            $warranties->decide($claim->public_id, $customerUser->id, $decision);
            $this->fail('Self review was allowed.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
        $warranties->decide($claim->public_id, $reviewer->id, $decision);
        $warranties->decide($claim->public_id, $reviewer->id, $decision);
        try {
            $warranties->decide($claim->public_id, $reviewer->id, [
                'status' => 'approved', 'notes' => 'Stale action', 'expected_status' => 'submitted',
            ]);
            $this->fail('Stale review was allowed.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }
        $history = $coverage->history($claim->public_id, $customerUser->id);
        $this->assertSame(['submitted', 'under_review'], array_column($history['events'], 'status'));
        $this->assertSame('under_review', $history['current_status']);
        try {
            $coverage->history($claim->public_id, $other->id);
            $this->fail('Foreign claim history was exposed.');
        } catch (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
        $warranties->decide($claim->public_id, $reviewer->id, [
            'status' => 'rejected', 'notes' => 'Review complete', 'expected_status' => 'under_review',
        ]);
        $capture = DB::table('marketplace_payment_attempts')->insertGetId([
            'public_id' => (string) Str::ulid(), 'marketplace_order_id' => $order, 'provider' => 'sandbox',
            'status' => 'captured', 'amount_minor' => 1200, 'currency' => 'JOD', 'captured_at' => now(),
        ]);
        DB::table('marketplace_returns')->insert([
            'public_id' => (string) Str::ulid(), 'marketplace_order_line_id' => $line,
            'requested_by' => $customerUser->id, 'decided_by' => $reviewer->id,
            'payment_attempt_id' => $capture, 'request_key' => 'warranty-full-refund', 'quantity' => 1,
            'reason' => 'Test refund', 'status' => 'refunded', 'refund_minor' => 1200, 'currency' => 'JOD',
        ]);
        $this->assertSame(0, $coverage->retainedQuantity($line, 1));
        $this->assertSame(0, (int) $warranties->mine($customerUser->id)->items()[0]->claim_available);
        try {
            $warranties->claim($customerUser->id, [...$input, 'request_key' => (string) Str::uuid()]);
            $this->fail('Claim for a fully refunded line was accepted.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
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
