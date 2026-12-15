<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ExternalPaymentRouteTest extends TestCase
{
    public function test_stripe_webhook_route_exists(): void
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($route) =>
                str_ends_with(
                    $route->uri(),
                    'marketplace/webhooks/stripe'
                )
            );

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertContains(
            'throttle:120,1',
            $route->gatherMiddleware()
        );
    }

    public function test_payment_monitor_requires_admin_security(): void
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($route) =>
                str_ends_with(
                    $route->uri(),
                    'admin/finance/external-payments'
                )
            );

        $this->assertNotNull($route);

        $middleware = $route->gatherMiddleware();

        $this->assertContains('auth:web', $middleware);
        $this->assertContains('admin.2fa', $middleware);
        $this->assertContains('role:super_admin', $middleware);
        $this->assertContains('account.active', $middleware);
    }
}