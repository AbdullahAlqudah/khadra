<?php

namespace Tests\Feature;

use App\Modules\Procurement\Services\PurchaseOrderService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\CreatesPartnerTestData;
use Tests\TestCase;

final class ProcurementSupplierProductOptionsTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesPartnerTestData;

    public function test_candidates_are_scoped_to_approved_request_supplier_currency_and_variant(): void
    {
        $organization = $this->createTestOrganization();
        $foreign = $this->createTestOrganization();
        $actor = $this->createTestUser();
        $activity = $this->createTestActivity('supplier', ['is_active' => true]);
        $partner = $this->createOrganizationTestPartner();
        $otherPartner = $this->createOrganizationTestPartner();
        $pa = $this->createTestPartnerActivity($partner, $activity);
        $otherPa = $this->createTestPartnerActivity($otherPartner, $activity);
        $supplier = DB::table('supplier_profiles')->insertGetId(['partner_activity_id' => $pa->id]);
        $otherSupplier = DB::table('supplier_profiles')->insertGetId(['partner_activity_id' => $otherPa->id]);

        foreach (['JOD', 'USD'] as $code) {
            DB::table('currencies')->upsert([[
                'code' => $code, 'name_ar' => $code, 'name_en' => $code,
                'decimal_places' => 3, 'is_active' => true,
            ]], ['code'], ['is_active']);
        }
        $currency = DB::table('currencies')->where('code', 'JOD')->value('id');
        $otherCurrency = DB::table('currencies')->where('code', 'USD')->value('id');

        $unique = strtolower((string) Str::ulid());
        $category = DB::table('product_categories')->insertGetId([
            'public_id' => (string) Str::ulid(), 'slug' => 'candidate-'.$unique,
            'name_ar' => 'Test', 'name_en' => 'Test',
        ]);
        $product = DB::table('products')->insertGetId([
            'public_id' => (string) Str::ulid(), 'product_category_id' => $category,
            'slug' => 'candidate-product-'.$unique, 'name_ar' => 'Test',
            'name_en' => 'Test', 'status' => 'published',
        ]);
        $unit = DB::table('units')->insertGetId([
            'code' => $unique, 'name_ar' => 'Unit', 'name_en' => 'Unit',
            'symbol' => 'pc', 'dimension' => 'count',
        ]);
        $variants = [];
        for ($i = 0; $i < 3; $i++) {
            $variants[] = DB::table('product_variants')->insertGetId([
                'public_id' => (string) Str::ulid(), 'product_id' => $product,
                'unit_id' => $unit, 'sku' => 'CAND-'.$unique.'-'.$i,
                'name_ar' => 'Test', 'name_en' => 'Test',
            ]);
        }
        $requestPublicId = (string) Str::ulid();
        $request = DB::table('purchase_requests')->insertGetId([
            'public_id' => $requestPublicId, 'organization_id' => $organization->id,
            'requested_by' => $actor->id, 'reference' => 'PR-'.$requestPublicId,
            'status' => 'approved',
        ]);
        foreach (array_slice($variants, 0, 2) as $variant) {
            DB::table('purchase_request_lines')->insert([
                'purchase_request_id' => $request, 'product_variant_id' => $variant,
                'quantity_milli' => 4000,
            ]);
        }

        $insert = function (int $profile, int $variant, int $curr, string $sku, string $status = 'active'): string {
            $id = (string) Str::ulid();
            DB::table('supplier_products')->insert([
                'public_id' => $id, 'supplier_profile_id' => $profile,
                'currency_id' => $curr, 'product_variant_id' => $variant,
                'sku' => $sku, 'name_ar' => $sku, 'name_en' => $sku,
                'unit' => 'pc', 'unit_price' => '2.500000',
                'available_quantity' => '20.000', 'minimum_order_quantity' => '1.000',
                'status' => $status,
            ]);
            return $id;
        };
        for ($i = 0; $i < 20; $i++) {
            $insert($supplier, $variants[0], $currency, 'candidate-'.$i);
        }
        $special = $insert($supplier, $variants[0], $currency, 'special-candidate');
        $second = $insert($supplier, $variants[1], $currency, 'second-variant');
        $insert($supplier, $variants[2], $currency, 'unrequested');
        $insert($otherSupplier, $variants[0], $currency, 'wrong-supplier');
        $insert($supplier, $variants[0], $otherCurrency, 'wrong-currency');
        $insert($supplier, $variants[0], $currency, 'archived', 'archived');

        $service = app(PurchaseOrderService::class);
        $result = $service->supplierProductOptions($organization->id, $requestPublicId, $supplier, $currency);
        $this->assertCount(21, $result['items']);
        $this->assertSame([(int) $variants[0]], $result['truncated_variant_ids']);
        $this->assertContains($second, array_column($result['items'], 'public_id'));
        $this->assertNotContains($special, array_column($result['items'], 'public_id'));
        foreach ($result['items'] as $item) {
            $this->assertSame((int) $supplier, (int) $item['supplier_profile_id']);
            $this->assertSame((int) $currency, (int) $item['currency_id']);
            $this->assertContains((int) $item['product_variant_id'], array_map('intval', array_slice($variants, 0, 2)));
        }
        $searched = $service->supplierProductOptions($organization->id, $requestPublicId, $supplier, $currency, 'special');
        $this->assertSame([$special], array_column($searched['items'], 'public_id'));

        $warehouse = DB::table('warehouses')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'organization_id' => $organization->id,
            'code' => 'MEGA38',
            'name_ar' => 'Warehouse',
            'name_en' => 'Warehouse',
            'is_active' => true,
        ]);

        $requestLine = DB::table('purchase_request_lines')
            ->where('purchase_request_id', $request)
            ->where('product_variant_id', $variants[0])
            ->first();

        $requests = app(
            \App\Modules\Procurement\Services\PurchaseRequestService::class
        );

        $responses = app(
            \App\Modules\Procurement\Services\SupplierOrderResponseService::class
        );

        $receiptService = app(
            \App\Modules\Procurement\Services\GoodsReceiptService::class
        );

        $create = function () use (
            $service, $organization, $actor, $requestPublicId,
            $supplier, $warehouse, $currency, $requestLine, $special
        ) {
            return $service->create(
                $organization->id,
                $actor->id,
                [
                    'purchase_request_public_id' => $requestPublicId,
                    'supplier_profile_id' => $supplier,
                    'warehouse_id' => $warehouse,
                    'currency_id' => $currency,
                    'request_key' => strtolower((string) Str::ulid()),
                    'lines' => [[
                        'purchase_request_line_id' => $requestLine->id,
                        'supplier_product_public_id' => $special,
                        'supplier_unit' => 'pc',
                        'quantity_milli' => 1000,
                        'unit_price' => '4.000000',
                    ]],
                ]
            );
        };

        $remaining = function () use (
            $requests, $organization, $requestPublicId, $requestLine
        ) {
            $detail = $requests->show(
                $organization->id, $requestPublicId
            );

            return (int) $detail['lines']
                ->firstWhere('id', $requestLine->id)
                ->remaining_milli;
        };

        $reservation = function ($lineId) {
            return DB::table('supplier_order_reservations')
                ->where('purchase_order_line_id', $lineId);
        };

        // Draft allocation, without supplier stock reservation.
        $draft = $create();

        $orderId = $draft['order']->public_id;
        $lineId = $draft['lines'][0]->id;

        $this->assertSame(3000, $remaining());
        $this->assertFalse($reservation($lineId)->exists());

        // Issue reserves immediately and retry does not double-reserve.
        $service->issue($organization->id, $orderId);
        $service->issue($organization->id, $orderId);

        $this->assertSame(1, $reservation($lineId)->count());
        $this->assertSame(
            'reserved',
            $reservation($lineId)->value('status')
        );

        // Decline releases supplier stock; buyer cancellation
        // also releases the purchase request allocation.
        $responses->respond($supplier, $actor->id, $orderId, [
            'status' => 'declined',
            'notes' => 'Cannot deliver',
        ]);

        $this->assertSame(
            'released',
            $reservation($lineId)->value('status')
        );

        $service->cancel($organization->id, $orderId);

        $this->assertSame(4000, $remaining());

        // Full replacement order lifecycle.
        $draft = $create();

        $orderId = $draft['order']->public_id;
        $lineId = $draft['lines'][0]->id;

        $service->issue($organization->id, $orderId);

        foreach (['accepted', 'preparing', 'dispatched'] as $status) {
            $responses->respond(
                $supplier,
                $actor->id,
                $orderId,
                ['status' => $status]
            );
        }

        $this->assertSame(
            'dispatched',
            $reservation($lineId)->value('status')
        );

        $this->assertEquals(
            19,
            DB::table('supplier_products')
                ->where('public_id', $special)
                ->value('available_quantity')
        );

        // A dispatched order is not cancellable.
        try {
            $service->cancel($organization->id, $orderId);
            $this->fail('Dispatched order cancellation was allowed.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        // Only accepted goods enter stock and payable valuation.
        $receiptFields = [
            'purchase_order_public_id' => $orderId,
            'request_key' => strtolower((string) Str::ulid()),
            'lines' => [[
                'purchase_order_line_id' => $lineId,
                'received_milli' => 1000,
                'accepted_milli' => 750,
                'rejected_milli' => 250,
                'inspection_notes' => 'Damaged goods',
            ]],
        ];

        $receipt = $receiptService->receive(
            $organization->id,
            $actor->id,
            $receiptFields
        );

        $replay = $receiptService->receive(
            $organization->id,
            $actor->id,
            $receiptFields
        );

        $this->assertSame(
            $receipt['receipt']->public_id,
            $replay['receipt']->public_id
        );

        $this->assertSame(
            $orderId,
            $receipt['order_link']->public_id
        );

        $this->assertSame(
            750,
            (int) DB::table('stock_balances')
                ->where('id', $receipt['lines'][0]->stock_balance_id)
                ->value('on_hand_milli')
        );

        $completed = $service->show($organization->id, $orderId);

        $this->assertSame(
            'received',
            $completed['order']->status
        );

        $this->assertSame(
            $requestPublicId,
            $completed['request_link']->public_id
        );

        $this->assertCount(1, $completed['related_receipts']);

        $scale = (int) DB::table('currencies')
            ->where('id', $currency)
            ->value('decimal_places');

        $this->assertSame(
            3 * (10 ** $scale),
            (int) $completed['financial_summary']->accepted_amount_minor
        );

        $this->assertSame(3000, $remaining());

        $this->expectException(NotFoundHttpException::class);
        $service->supplierProductOptions($foreign->id, $requestPublicId, $supplier, $currency);
    }
}
