<?php

namespace Tests\Feature\Security;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminRouteProtectionTest extends TestCase
{
    private function adminRoutes(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) =>
                str_starts_with($route->uri(), 'api/v1/admin/')
            )
            ->values()
            ->all();
    }

    public function test_admin_api_routes_are_registered(): void
    {
        $this->assertNotEmpty($this->adminRoutes());
    }

    public function test_admin_api_routes_require_authentication(): void
    {
        foreach ($this->adminRoutes() as $route) {
            $middleware = $route->gatherMiddleware();

            $this->assertTrue(
                in_array('auth:web', $middleware, true) ||
                in_array('auth:sanctum', $middleware, true),
                $route->uri()
            );
        }
    }

    public function test_admin_api_routes_require_two_factor(): void
    {
        foreach ($this->adminRoutes() as $route) {
            $this->assertContains(
                'admin.2fa',
                $route->gatherMiddleware(),
                $route->uri()
            );
        }
    }

    public function test_admin_api_routes_require_active_accounts(): void
    {
        foreach ($this->adminRoutes() as $route) {
            $this->assertContains(
                'account.active',
                $route->gatherMiddleware(),
                $route->uri()
            );
        }
    }

    public function test_admin_api_routes_require_session_security(): void
    {
        foreach ($this->adminRoutes() as $route) {
            $this->assertContains(
                'session.security',
                $route->gatherMiddleware(),
                $route->uri()
            );
        }
    }

    public function test_admin_api_routes_disable_sensitive_caching(): void
    {
        foreach ($this->adminRoutes() as $route) {
            $this->assertContains(
                'sensitive.no-cache',
                $route->gatherMiddleware(),
                $route->uri()
            );
        }
    }

    public function test_admin_api_routes_require_roles_or_permissions(): void
    {
        foreach ($this->adminRoutes() as $route) {
            $middleware = $route->gatherMiddleware();

            $protected = collect($middleware)->contains(
                fn ($value) =>
                    str_starts_with($value, 'role:') ||
                    str_starts_with($value, 'permission:') ||
                    str_starts_with($value, 'role_or_permission:') ||
                    str_starts_with($value, 'can:')
            );

            $this->assertTrue($protected, $route->uri());
        }
    }
}