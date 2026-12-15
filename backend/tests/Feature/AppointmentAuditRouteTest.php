<?php

namespace Tests\Feature;

use App\Modules\Services\Observers\AgriculturalAppointmentObserver;
use App\Modules\Services\Services\AppointmentAuditHistory;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AppointmentAuditRouteTest extends TestCase
{
    private function auditRoute()
    {
        return Route::getRoutes()->getByName(
            'api.v1.admin.agricultural-appointment-audit.index'
        );
    }

    public function test_audit_route_exists(): void
    {
        $route = $this->auditRoute();

        $this->assertNotNull($route);

        $this->assertSame(
            'api/v1/admin/agricultural-appointment-audit/{appointment}',
            $route->uri()
        );
    }

    public function test_audit_requires_authentication(): void
    {
        $middleware = $this->auditRoute()
            ->gatherMiddleware();

        $this->assertContains('auth:web', $middleware);

        $this->assertContains(
            'session.security',
            $middleware
        );

        $this->assertContains(
            'account.active',
            $middleware
        );
    }

    public function test_audit_requires_super_admin(): void
    {
        $this->assertContains(
            'role:super_admin',
            $this->auditRoute()->gatherMiddleware()
        );
    }

    public function test_audit_preserves_two_factor_authentication(): void
    {
        $this->assertContains(
            'admin.2fa',
            $this->auditRoute()->gatherMiddleware()
        );
    }

    public function test_audit_is_read_only(): void
    {
        $methods = $this->auditRoute()->methods();

        $this->assertContains('GET', $methods);
        $this->assertNotContains('POST', $methods);
        $this->assertNotContains('PUT', $methods);
        $this->assertNotContains('DELETE', $methods);
    }

    public function test_audit_uses_sensitive_no_cache(): void
    {
        $this->assertContains(
            'sensitive.no-cache',
            $this->auditRoute()->gatherMiddleware()
        );
    }

    public function test_audit_service_is_resolvable(): void
    {
        $this->assertInstanceOf(
            AppointmentAuditHistory::class,
            app(AppointmentAuditHistory::class)
        );
    }

    public function test_observer_is_resolvable(): void
    {
        $this->assertInstanceOf(
            AgriculturalAppointmentObserver::class,
            app(AgriculturalAppointmentObserver::class)
        );
    }
}