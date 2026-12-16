<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LogisticsCustomerCareSecurityTest extends TestCase
{
    private function matchingRoutes(string $prefix): array
    {
        return array_values(array_filter(
            Route::getRoutes()->getRoutes(),
            static fn ($route) => str_starts_with(
                $route->uri(),
                $prefix
            )
        ));
    }

    private function assertProtectedRoutes(
        array $routes,
        array $required
    ): void {
        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $middleware = $route->gatherMiddleware();

            foreach ($required as $name) {
                $this->assertContains(
                    $name,
                    $middleware,
                    $route->uri().' missing '.$name
                );
            }
        }
    }

    public function test_database_is_isolated(): void
    {
        $this->assertTrue(app()->environment('testing'));

        $this->assertSame(
            'khadra_testing_wamp_20261216_141205',
            DB::selectOne('SELECT DATABASE() AS name')->name
        );
    }

    public function test_customer_care_routes_require_authentication(): void
    {
        $this->assertProtectedRoutes(
            $this->matchingRoutes('api/v1/my-customer-care'),
            [
                'auth:web',
                'session.security',
                'account.active',
                'sensitive.no-cache',
            ]
        );
    }

    public function test_admin_customer_care_preserves_security(): void
    {
        $this->assertProtectedRoutes(
            $this->matchingRoutes('api/v1/admin/customer-care'),
            [
                'auth:web',
                'session.security',
                'account.active',
                'admin.2fa',
                'role:super_admin',
                'sensitive.no-cache',
            ]
        );
    }

    public function test_delivery_history_is_read_only_and_protected(): void
    {
        $routes = $this->matchingRoutes(
            'api/v1/admin/operations/deliveries/{delivery}/history'
        );

        $this->assertProtectedRoutes($routes, [
            'auth:web',
            'session.security',
            'account.active',
            'admin.2fa',
            'role:super_admin',
            'sensitive.no-cache',
        ]);

        foreach ($routes as $route) {
            $this->assertContains('GET', $route->methods());

            $this->assertEmpty(array_diff(
                $route->methods(),
                ['GET', 'HEAD']
            ));
        }
    }

    public function test_operations_audit_is_protected(): void
    {
        $this->assertProtectedRoutes(
            $this->matchingRoutes('api/v1/admin/erp/workflow-audit'),
            [
                'auth:web',
                'session.security',
                'account.active',
                'admin.2fa',
                'role:super_admin',
            ]
        );
    }

    public function test_guest_cannot_read_customer_tickets(): void
    {
        $this->getJson(
            '/api/v1/my-customer-care/tickets'
        )->assertUnauthorized();
    }

    public function test_guest_cannot_read_admin_tickets(): void
    {
        $this->getJson(
            '/api/v1/admin/customer-care/tickets'
        )->assertUnauthorized();
    }

    public function test_guest_cannot_read_delivery_history(): void
    {
        $this->getJson(
            '/api/v1/admin/operations/deliveries/'
            .'01ARZ3NDEKTSV4RRFFQ69G5FAV/history'
        )->assertUnauthorized();
    }

    public function test_guest_cannot_access_operations_audit(): void
    {
        $this->getJson(
            '/api/v1/admin/erp/workflow-audit'
        )->assertUnauthorized();
    }

    public function test_customer_care_mutations_do_not_use_get(): void
    {
        $routes = array_merge(
            $this->matchingRoutes('api/v1/admin/customer-care'),
            $this->matchingRoutes('api/v1/my-customer-care')
        );

        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $action = $route->getActionMethod();

            if (in_array($action, [
                'store',
                'transition',
                'adminReply',
                'reply',
                'createTicket',
                'submitClaim',
                'submitFeedback',
            ], true)) {
                $this->assertNotContains(
                    'GET',
                    $route->methods(),
                    $route->uri()
                );
            }
        }
    }
}