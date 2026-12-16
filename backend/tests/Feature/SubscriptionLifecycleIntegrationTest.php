<?php

namespace Tests\Feature;

use App\Modules\Subscriptions\Services\SubscriptionExpiryService;
use App\Modules\Subscriptions\Services\SubscriptionFinancialReport;
use App\Modules\Subscriptions\Services\SubscriptionRenewalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class SubscriptionLifecycleIntegrationTest extends TestCase
{
    public function test_safe_database(): void
    {
        $this->assertSame(
            'khadra_testing_wamp_20261216_141205',
            DB::connection()->getDatabaseName()
        );
    }

    public function test_expiry_is_idempotent_for_missing_user(): void
    {
        $service = app(SubscriptionExpiryService::class);

        $this->assertSame(
            0,
            $service->expireForUser(0, now())
        );

        $this->assertSame(
            0,
            $service->expireForUser(0, now())
        );
    }

    public function test_renewal_service_resolves(): void
    {
        $this->assertInstanceOf(
            SubscriptionRenewalService::class,
            app(SubscriptionRenewalService::class)
        );
    }

    public function test_financial_report_is_not_fake_revenue(): void
    {
        $report = app(SubscriptionFinancialReport::class)
            ->inspect();

        $this->assertFalse(
            $report['verified_subscription_revenue_available']
        );

        $this->assertArrayHasKey(
            'pending_paid_requests',
            $report
        );

        $this->assertArrayHasKey(
            'active_free_subscriptions',
            $report
        );
    }

    public function test_report_is_read_only(): void
    {
        $before = DB::table('user_subscriptions')
            ->orderBy('id')->get()->toJson();

        app(SubscriptionFinancialReport::class)->inspect();

        $after = DB::table('user_subscriptions')
            ->orderBy('id')->get()->toJson();

        $this->assertSame($before, $after);
    }

    public function test_financial_route_requires_two_factor(): void
    {
        $route = collect(Route::getRoutes())->first(
            fn ($route) => str_ends_with(
                $route->uri(),
                'admin/finance/subscription-report'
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

    public function test_renewal_route_is_authenticated(): void
    {
        $route = collect(Route::getRoutes())->first(
            fn ($route) => str_ends_with(
                $route->uri(),
                'my-operations/subscriptions/{subscription}/renew'
            )
        );

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());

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

    public function test_expiration_command_registered(): void
    {
        $this->assertArrayHasKey(
            'khadra:subscriptions-expire',
            \Illuminate\Support\Facades\Artisan::all()
        );
    }
}