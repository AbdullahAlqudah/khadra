<?php

namespace Tests\Feature;

use App\Modules\Inventory\Services\BatchIntegrityAudit;
use App\Modules\Inventory\Services\InventoryIntegrityAudit;
use App\Modules\Inventory\Services\InventoryOperationalMetrics;
use App\Modules\Inventory\Services\ReceiptBatchService;
use App\Modules\Procurement\Services\ProcurementIntegrityAudit;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ErpIntegrationIntegrityTest extends TestCase
{
    public function test_receipt_batch_requires_transaction(): void
    {
        $this->expectException(\LogicException::class);

        app(ReceiptBatchService::class)->record(
            1, 1, 100, []
        );
    }

    public function test_procurement_audit_executes(): void
    {
        $this->assertSame('testing', app()->environment());

        $this->assertSame(
            'khadra_testing_wamp_20261216_141205',
            DB::selectOne('SELECT DATABASE() AS db')->db
        );

        $result = app(
            ProcurementIntegrityAudit::class
        )->inspect();

        $this->assertIsArray($result);

        foreach ($result as $violation) {
            $this->assertArrayHasKey('type', $violation);
            $this->assertGreaterThan(0, $violation['count']);
        }
    }

    public function test_batch_audit_returns_warnings(): void
    {
        $report = app(BatchIntegrityAudit::class)->inspect();

        $this->assertArrayHasKey('violations', $report);

        foreach ([
            'expired_stock_batches',
            'expiring_stock_batches',
            'receipt_lines_without_batch',
        ] as $key) {
            $this->assertArrayHasKey(
                $key,
                $report['warnings']
            );

            $this->assertGreaterThanOrEqual(
                0,
                $report['warnings'][$key]
            );
        }
    }

    public function test_operational_metrics_use_actual_data(): void
    {
        $report = app(
            InventoryOperationalMetrics::class
        )->inspect();

        $this->assertSame(
            DB::table('stock_balances')
                ->where('on_hand_milli', 0)
                ->count(),
            $report['out_of_stock_balances']
        );

        $this->assertSame(
            DB::table('goods_receipts')
                ->where('status', 'posted')
                ->count(),
            $report['posted_goods_receipts']
        );
    }

    public function test_combined_audit_contains_new_metrics(): void
    {
        $report = app(
            InventoryIntegrityAudit::class
        )->inspect();

        $this->assertArrayHasKey(
            'expired_stock_batches',
            $report['warnings']
        );

        $this->assertArrayHasKey(
            'out_of_stock_balances',
            $report['counts']
        );
    }

    public function test_batch_audit_is_read_only(): void
    {
        $before = DB::table('stock_batches')
            ->orderBy('id')
            ->get()
            ->toJson();

        app(BatchIntegrityAudit::class)->inspect();

        $this->assertSame(
            $before,
            DB::table('stock_batches')
                ->orderBy('id')
                ->get()
                ->toJson()
        );
    }

    public function test_procurement_audit_is_read_only(): void
    {
        $before = DB::table('goods_receipt_lines')
            ->orderBy('id')
            ->get()
            ->toJson();

        app(ProcurementIntegrityAudit::class)->inspect();

        $this->assertSame(
            $before,
            DB::table('goods_receipt_lines')
                ->orderBy('id')
                ->get()
                ->toJson()
        );
    }
}