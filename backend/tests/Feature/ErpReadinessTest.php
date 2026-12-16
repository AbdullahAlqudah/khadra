<?php

namespace Tests\Feature;

use App\Modules\Inventory\Services\ErpReadinessService;
use App\Modules\Inventory\Services\EligibleStockService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class ErpReadinessTest extends TestCase
{
    public function test_safe_database(): void
    {
        $this->assertSame(
            'khadra_testing_wamp_20261216_141205',
            DB::connection()->getDatabaseName()
        );
    }

    public function test_services_resolve(): void
    {
        $this->assertInstanceOf(
            ErpReadinessService::class,
            app(ErpReadinessService::class)
        );

        $this->assertInstanceOf(
            EligibleStockService::class,
            app(EligibleStockService::class)
        );
    }

    public function test_all_modules_are_reported(): void
    {
        $report = app(ErpReadinessService::class)->inspect();

        foreach ([
            'inventory',
            'batch_allocations',
            'workforce',
            'commerce_finance',
        ] as $module) {
            $this->assertArrayHasKey(
                $module,
                $report['modules']
            );

            $this->assertArrayHasKey(
                $module,
                $report['reports']
            );
        }
    }

    public function test_overall_health_matches_modules(): void
    {
        $report = app(ErpReadinessService::class)->inspect();

        $expected = collect($report['modules'])->every(
            fn ($module) => $module['healthy'] === true
        );

        $this->assertSame($expected, $report['healthy']);
    }

    public function test_readiness_is_read_only(): void
    {
        $before = DB::table('stock_movements')
            ->orderBy('id')
            ->get()
            ->toJson();

        app(ErpReadinessService::class)->inspect();

        $this->assertSame(
            $before,
            DB::table('stock_movements')
                ->orderBy('id')
                ->get()
                ->toJson()
        );
    }

    public function test_readiness_route_is_protected(): void
    {
        $route = collect(Route::getRoutes())->first(
            fn ($route) => str_ends_with(
                $route->uri(),
                'admin/erp/readiness'
            )
        );

        $this->assertNotNull($route);

        foreach ([
            'auth:web',
            'admin.2fa',
            'role:super_admin',
            'session.security',
            'account.active',
        ] as $middleware) {
            $this->assertContains(
                $middleware,
                $route->gatherMiddleware()
            );
        }
    }

    public function test_command_registered(): void
    {
        $this->assertArrayHasKey(
            'khadra:erp-readiness',
            Artisan::all()
        );
    }
}