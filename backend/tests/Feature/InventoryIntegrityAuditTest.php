<?php

namespace Tests\Feature;

use App\Modules\Inventory\Services\InventoryIntegrityAudit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class InventoryIntegrityAuditTest extends TestCase
{
    private function route()
    {
        return Route::getRoutes()->getByName(
            'api.v1.admin.inventory.integrity'
        );
    }

    public function test_route_exists(): void
    {
        $this->assertNotNull($this->route());
    }

    public function test_route_requires_authentication(): void
    {
        $this->assertContains(
            'auth:web',
            $this->route()->gatherMiddleware()
        );
    }

    public function test_route_requires_super_admin(): void
    {
        $this->assertContains(
            'role:super_admin',
            $this->route()->gatherMiddleware()
        );
    }

    public function test_route_requires_two_factor(): void
    {
        $this->assertContains(
            'admin.2fa',
            $this->route()->gatherMiddleware()
        );
    }

    public function test_route_prevents_sensitive_caching(): void
    {
        $this->assertContains(
            'sensitive.no-cache',
            $this->route()->gatherMiddleware()
        );
    }

    public function test_route_is_read_only(): void
    {
        $this->assertSame(
            ['GET', 'HEAD'],
            $this->route()->methods()
        );
    }

    public function test_command_is_registered(): void
    {
        $this->assertArrayHasKey(
            'khadra:inventory-integrity',
            Artisan::all()
        );
    }

    public function test_command_is_scheduled(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains(
                $event->command ?? '',
                'khadra:inventory-integrity'
            ))->values();

        $this->assertCount(1, $events);
        $this->assertSame('0 * * * *', $events[0]->expression);
        $this->assertTrue($events[0]->withoutOverlapping);
    }

    public function test_report_uses_actual_database_counts(): void
    {
        $this->assertSame('testing', app()->environment());

        $this->assertSame(
            'khadra_testing_wamp_20261216_141205',
            DB::selectOne('SELECT DATABASE() AS db')->db
        );

        $report = app(InventoryIntegrityAudit::class)->inspect();

        foreach ([
            'warehouses',
            'inventory_items',
            'stock_balances',
            'stock_movements',
            'purchase_orders',
        ] as $table) {
            $this->assertSame(
                DB::table($table)->count(),
                $report['counts'][$table]
            );
        }
    }

    public function test_report_health_matches_violations(): void
    {
        $report = app(InventoryIntegrityAudit::class)->inspect();

        $this->assertSame(
            $report['violations'] === [],
            $report['healthy']
        );
    }

    public function test_audit_does_not_modify_records(): void
    {
        $tables = [
            'stock_balances',
            'stock_movements',
            'stock_reservations',
            'purchase_orders',
            'purchase_order_lines',
        ];

        $before = [];

        foreach ($tables as $table) {
            $before[$table] = DB::table($table)
                ->orderBy('id')->get()->toJson();
        }

        app(InventoryIntegrityAudit::class)->inspect();

        foreach ($tables as $table) {
            $this->assertSame(
                $before[$table],
                DB::table($table)->orderBy('id')->get()->toJson()
            );
        }
    }
}