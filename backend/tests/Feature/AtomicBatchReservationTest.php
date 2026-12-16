<?php

namespace Tests\Feature;

use App\Modules\Inventory\Services\BatchReservationService;
use App\Modules\Inventory\Services\BatchAllocationMonitor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

final class AtomicBatchReservationTest extends TestCase
{
    public function test_safe_database(): void
    {
        $this->assertSame(
            'khadra_testing_wamp_20261216_141205',
            DB::connection()->getDatabaseName()
        );
    }

    public function test_reservation_service_resolves(): void
    {
        $this->assertInstanceOf(
            BatchReservationService::class,
            app(BatchReservationService::class)
        );
    }

    public function test_allocation_requires_transaction(): void
    {
        $this->expectException(\LogicException::class);

        app(BatchReservationService::class)->allocate(
            (object) ['id' => 0],
            0,
            1000
        );
    }

    public function test_resolution_requires_transaction(): void
    {
        $this->expectException(\LogicException::class);

        app(BatchReservationService::class)->resolve(
            (object) ['id' => 0],
            (object) ['id' => 0],
            'consumed'
        );
    }

    public function test_monitor_report_structure(): void
    {
        $report = app(
            BatchAllocationMonitor::class
        )->inspect();

        foreach ([
            'status',
            'healthy',
            'counts',
            'warnings',
            'violations',
            'checked_at',
        ] as $key) {
            $this->assertArrayHasKey($key, $report);
        }
    }

    public function test_monitor_status_is_valid(): void
    {
        $report = app(
            BatchAllocationMonitor::class
        )->inspect();

        $this->assertContains(
            $report['status'],
            [
                'healthy',
                'warning',
                'attention_required',
            ]
        );
    }

    public function test_monitor_does_not_modify_stock(): void
    {
        $tables = [
            'stock_balances',
            'stock_batches',
            'stock_reservations',
            'stock_batch_allocations',
            'stock_movements',
        ];

        $before = [];

        foreach ($tables as $table) {
            $before[$table] = DB::table($table)
                ->orderBy('id')
                ->get()
                ->toJson();
        }

        app(BatchAllocationMonitor::class)->inspect();

        foreach ($tables as $table) {
            $this->assertSame(
                $before[$table],
                DB::table($table)
                    ->orderBy('id')
                    ->get()
                    ->toJson()
            );
        }
    }

    public function test_monitor_route_is_protected(): void
    {
        $route = collect(Route::getRoutes())->first(
            fn ($route) => str_ends_with(
                $route->uri(),
                'admin/inventory/batch-allocations'
            )
        );

        $this->assertNotNull($route);

        foreach ([
            'auth:web',
            'admin.2fa',
            'role:super_admin',
            'account.active',
            'session.security',
            'sensitive.no-cache',
        ] as $middleware) {
            $this->assertContains(
                $middleware,
                $route->gatherMiddleware()
            );
        }

        $this->assertContains('GET', $route->methods());
        $this->assertNotContains('POST', $route->methods());
    }

    public function test_monitor_command_exists(): void
    {
        $this->assertArrayHasKey(
            'khadra:batch-allocation-integrity',
            Artisan::all()
        );
    }
}