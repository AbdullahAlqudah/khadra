<?php

namespace Tests\Feature;

use App\Modules\Finance\Services\MonetizationIntegrityService;
use App\Modules\Subscriptions\Services\SubscriptionEntitlementService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class MonetizationIntegrationTest extends TestCase
{
    public function test_safe_database(): void
    {
        $this->assertSame(
            'khadra_testing_wamp_20261216_141205',
            DB::connection()->getDatabaseName()
        );
    }

    public function test_report(): void
    {
        $report = app(MonetizationIntegrityService::class)
            ->inspect();

        $this->assertSame(
            $report['violations'] === [],
            $report['healthy']
        );

        $this->assertArrayHasKey('metrics', $report);
        $this->assertArrayHasKey('checked_at', $report);
    }

    public function test_missing_user_has_no_entitlements(): void
    {
        $report = app(SubscriptionEntitlementService::class)
            ->inspect(0);

        $this->assertFalse($report['active']);
        $this->assertSame([], $report['features']);
    }

    public function test_admin_route_security(): void
    {
        $route = collect(Route::getRoutes())->first(
            fn ($route) => str_ends_with(
                $route->uri(),
                'admin/finance/monetization-integrity'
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

    public function test_entitlements_route_security(): void
    {
        $route = collect(Route::getRoutes())->first(
            fn ($route) => str_ends_with(
                $route->uri(),
                'my-operations/entitlements'
            )
        );

        $this->assertNotNull($route);

        foreach ([
            'auth:web',
            'account.active',
            'session.security',
        ] as $middleware) {
            $this->assertContains(
                $middleware,
                $route->gatherMiddleware()
            );
        }
    }
}