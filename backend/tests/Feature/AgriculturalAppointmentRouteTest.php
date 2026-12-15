<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AgriculturalAppointmentRouteTest extends TestCase
{
    private function appointmentRoutes()
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(
                fn ($route) =>
                    str_contains(
                        $route->getActionName(),
                        'AgriculturalAppointmentController@'
                    )
            );
    }

    public function test_all_appointment_routes_are_registered(): void
    {
        $this->assertCount(9, $this->appointmentRoutes());
    }

    public function test_all_appointment_routes_require_authentication(): void
    {
        foreach ($this->appointmentRoutes() as $route) {
            $middleware = $route->gatherMiddleware();

            $this->assertContains('auth:web', $middleware);
            $this->assertContains('session.security', $middleware);
            $this->assertContains('account.active', $middleware);
            $this->assertContains('sensitive.no-cache', $middleware);
        }
    }

    public function test_admin_routes_preserve_two_factor_security(): void
    {
        $routes = $this->appointmentRoutes()
            ->filter(
                fn ($route) =>
                    str_contains($route->uri(), '/admin/')
            );

        $this->assertCount(3, $routes);

        foreach ($routes as $route) {
            $this->assertContains(
                'admin.2fa',
                $route->gatherMiddleware()
            );

            $this->assertContains(
                'role:super_admin',
                $route->gatherMiddleware()
            );
        }
    }

    public function test_no_appointment_mutation_uses_get(): void
    {
        foreach ($this->appointmentRoutes() as $route) {
            $action = $route->getActionName();

            if (
                str_ends_with($action, '@propose')
                || str_ends_with($action, '@respond')
                || str_ends_with($action, '@cancel')
                || str_ends_with($action, '@adminCancel')
            ) {
                $this->assertNotContains('GET', $route->methods());
                $this->assertContains('POST', $route->methods());
            }
        }
    }

    public function test_customer_consent_route_is_registered(): void
    {
        $route = Route::getRoutes()->getByName(
            'api.v1.customer.agricultural-services.appointments.respond'
        );

        $this->assertNotNull($route);

        $this->assertSame(
            'api/v1/customer/agricultural-services/appointments/{appointment}/respond',
            $route->uri()
        );

        $this->assertStringEndsWith(
            'AgriculturalAppointmentController@respond',
            $route->getActionName()
        );

        $this->assertContains('POST', $route->methods());

        $this->assertContains(
            'auth:web',
            $route->gatherMiddleware()
        );
    }

    public function test_expert_consent_route_is_preserved(): void
    {
        $route = Route::getRoutes()->getByName(
            'api.v1.account.agricultural-appointments.respond'
        );

        $this->assertNotNull($route);

        $this->assertSame(
            'api/v1/account/agricultural-appointments/{appointment}/respond',
            $route->uri()
        );

        $this->assertContains('POST', $route->methods());
    }

    public function test_appointment_route_names_are_unique(): void
    {
        $names = $this->appointmentRoutes()
            ->map(fn ($route) => $route->getName());

        $this->assertCount(9, $names);
        $this->assertCount(9, $names->unique());
    }
}