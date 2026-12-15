<?php

namespace Tests\Feature;

use App\Modules\Services\Services\AppointmentEventRecorder;
use App\Modules\Services\Services\AppointmentNotificationInbox;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AppointmentNotificationRouteTest extends TestCase
{
    private function routes()
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(
                fn ($route) => str_contains(
                    $route->getActionName(),
                    'AppointmentNotificationController@'
                )
            );
    }

    public function test_three_notification_routes_exist(): void
    {
        $this->assertCount(3, $this->routes());
    }

    public function test_notification_routes_are_authenticated(): void
    {
        foreach ($this->routes() as $route) {
            $middleware = $route->gatherMiddleware();

            $this->assertContains('auth:web', $middleware);

            $this->assertContains(
                'session.security',
                $middleware
            );

            $this->assertContains(
                'account.active',
                $middleware
            );

            $this->assertContains(
                'sensitive.no-cache',
                $middleware
            );
        }
    }

    public function test_notification_mutations_use_post(): void
    {
        foreach ($this->routes() as $route) {
            if (
                str_ends_with(
                    $route->getActionName(),
                    '@index'
                )
            ) {
                continue;
            }

            $this->assertContains(
                'POST',
                $route->methods()
            );

            $this->assertNotContains(
                'GET',
                $route->methods()
            );
        }
    }

    public function test_notification_services_are_resolvable(): void
    {
        $this->assertInstanceOf(
            AppointmentNotificationInbox::class,
            app(AppointmentNotificationInbox::class)
        );

        $this->assertInstanceOf(
            AppointmentEventRecorder::class,
            app(AppointmentEventRecorder::class)
        );
    }

    public function test_notification_route_names_are_unique(): void
    {
        $names = $this->routes()
            ->map(fn ($route) => $route->getName());

        $this->assertCount(3, $names->unique());
    }
}