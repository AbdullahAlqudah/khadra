<?php

namespace Tests\Feature;

use App\Modules\Inventory\Services\BatchAllocationIntegrityAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class BatchAllocationPersistenceTest extends TestCase
{
    public function test_safe_database(): void
    {
        $this->assertSame(
            'khadra_testing_wamp_20261216_141205',
            DB::connection()->getDatabaseName()
        );
    }

    public function test_allocation_table_exists(): void
    {
        $this->assertTrue(
            Schema::hasTable('stock_batch_allocations')
        );
    }

    public function test_required_columns_exist(): void
    {
        $this->assertTrue(
            Schema::hasColumns(
                'stock_batch_allocations',
                [
                    'stock_reservation_id',
                    'stock_batch_id',
                    'quantity_milli',
                    'status',
                    'resolved_at',
                ]
            )
        );
    }

    public function test_unique_allocation_index_exists(): void
    {
        $this->assertTrue(
            Schema::hasIndex(
                'stock_batch_allocations',
                [
                    'stock_reservation_id',
                    'stock_batch_id',
                ],
                'unique'
            )
        );
    }

    public function test_audit_report_structure(): void
    {
        $report = app(
            BatchAllocationIntegrityAudit::class
        )->inspect();

        foreach ([
            'healthy',
            'violations',
            'warnings',
            'counts',
            'checked_at',
        ] as $key) {
            $this->assertArrayHasKey($key, $report);
        }
    }

    public function test_audit_is_read_only(): void
    {
        $before = DB::table('stock_batch_allocations')
            ->orderBy('id')
            ->get()
            ->toJson();

        app(BatchAllocationIntegrityAudit::class)
            ->inspect();

        $after = DB::table('stock_batch_allocations')
            ->orderBy('id')
            ->get()
            ->toJson();

        $this->assertSame($before, $after);
    }
}