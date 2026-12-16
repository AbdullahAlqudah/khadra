<?php

namespace Tests\Feature;

use App\Modules\Inventory\Services\FefoStockPlanner;
use App\Modules\Workforce\Services\WorkforceOperationalMonitor;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class WorkforceOperationalMonitorTest extends TestCase
{
    public function test_safe_database(): void
    {
        $this->assertSame(
            'khadra_testing_wamp_20261216_141205',
            DB::connection()->getDatabaseName()
        );
    }

    public function test_monitor_resolves(): void
    {
        $this->assertInstanceOf(
            WorkforceOperationalMonitor::class,
            app(WorkforceOperationalMonitor::class)
        );
    }

    public function test_fefo_planner_resolves(): void
    {
        $this->assertInstanceOf(
            FefoStockPlanner::class,
            app(FefoStockPlanner::class)
        );
    }

    public function test_monitor_report_structure(): void
    {
        $report = app(
            WorkforceOperationalMonitor::class
        )->inspect();

        foreach ([
            'healthy',
            'counts',
            'violations',
            'skipped',
            'metrics',
            'checked_at',
        ] as $key) {
            $this->assertArrayHasKey($key, $report);
        }
    }

    public function test_health_matches_findings(): void
    {
        $report = app(
            WorkforceOperationalMonitor::class
        )->inspect();

        $this->assertSame(
            $report['violations'] === []
                && $report['skipped'] === [],
            $report['healthy']
        );
    }

    public function test_pending_compensation_count(): void
    {
        $report = app(
            WorkforceOperationalMonitor::class
        )->inspect();

        $this->assertSame(
            DB::table('employee_compensations')
                ->whereNull('approved_by_user_id')
                ->count(),
            $report['metrics']['pending_compensations']
        );
    }

    public function test_monitor_is_read_only(): void
    {
        $before = DB::table('employee_compensations')
            ->orderBy('id')
            ->get()
            ->toJson();

        app(WorkforceOperationalMonitor::class)->inspect();

        $after = DB::table('employee_compensations')
            ->orderBy('id')
            ->get()
            ->toJson();

        $this->assertSame($before, $after);
    }

    public function test_monitor_route_is_protected(): void
    {
        $route = collect(Route::getRoutes())->first(
            fn ($route) => str_ends_with(
                $route->uri(),
                'admin/workforce/integrity'
            )
        );

        $this->assertNotNull($route);

        foreach ([
            'auth:web',
            'account.active',
            'admin.2fa',
            'role:super_admin',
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

    public function test_console_command_exists(): void
    {
        $this->assertArrayHasKey(
            'khadra:workforce-integrity',
            Artisan::all()
        );
    }
}