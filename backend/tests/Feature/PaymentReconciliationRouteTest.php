<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PaymentReconciliationRouteTest extends TestCase
{
    public function test_reconciliation_route_is_read_only_and_secured(): void
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($route) =>
                str_ends_with(
                    $route->uri(),
                    'admin/finance/payment-reconciliation/{transfer}'
                )
            );

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertNotContains('POST', $route->methods());

        foreach ([
            'auth:web',
            'stateful.session',
            'session.security',
            'account.active',
            'admin.2fa',
            'role:super_admin',
        ] as $middleware) {
            $this->assertContains(
                $middleware,
                $route->gatherMiddleware()
            );
        }
    }
}