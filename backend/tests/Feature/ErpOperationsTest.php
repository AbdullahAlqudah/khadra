<?php

namespace Tests\Feature;

use App\Modules\Inventory\Services\ErpOperationsService;
use App\Modules\Inventory\Services\StockTrackingAudit;
use App\Modules\Procurement\Services\ProcurementQualityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

final class ErpOperationsTest extends TestCase
{
    public function test_safe_database(): void
    {
        $this->assertSame(
            'khadra_testing_wamp_20261216_141205',
            DB::connection()->getDatabaseName()
        );
    }

    public function test_operations_report_structure(): void
    {
        $report = app(ErpOperationsService::class)->inspect();

        foreach ([
            'healthy',
            'tracking',
            'procurement',
            'workforce',
            'checked_at',
        ] as $key) {
            $this->assertArrayHasKey($key, $report);
        }
    }

    public function test_procurement_quantities_reconcile(): void
    {
        $report = app(
            ProcurementQualityService::class
        )->inspect();

        $this->assertSame(
            $report['received_milli'],
            $report['accepted_milli']
                + $report['rejected_milli']
        );
    }

    public function test_quality_rates(): void
    {
        $report = app(
            ProcurementQualityService::class
        )->inspect();

        if ($report['received_milli'] === 0) {
            $this->assertNull($report['acceptance_rate']);
            $this->assertNull($report['rejection_rate']);
        } else {
            $this->assertEqualsWithDelta(
                100,
                $report['acceptance_rate']
                    + $report['rejection_rate'],
                0.02
            );
        }
    }

    public function test_tracking_health_matches_violations(): void
    {
        $report = app(StockTrackingAudit::class)->inspect();

        $this->assertSame(
            $report['violations'] === [],
            $report['healthy']
        );
    }

    public function test_operations_is_read_only(): void
    {
        $before = DB::table('stock_balances')
            ->orderBy('id')
            ->get()
            ->toJson();

        app(ErpOperationsService::class)->inspect();

        $this->assertSame(
            $before,
            DB::table('stock_balances')
                ->orderBy('id')
                ->get()
                ->toJson()
        );
    }

    public function test_operations_route_security(): void
    {
        $route = collect(Route::getRoutes())->first(
            fn ($route) => str_ends_with(
                $route->uri(),
                'admin/erp/operations'
            )
        );

        $this->assertNotNull($route);

        foreach ([
            'auth:web',
            'admin.2fa',
            'role:super_admin',
            'account.active',
            'session.security',
        ] as $middleware) {
            $this->assertContains(
                $middleware,
                $route->gatherMiddleware()
            );
        }
    }

    public function test_operations_command_registered(): void
    {
        $this->assertArrayHasKey(
            'khadra:erp-operations',
            Artisan::all()
        );
    }
}