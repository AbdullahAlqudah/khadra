<?php

namespace Tests\Feature;

use App\Modules\Services\Services\AppointmentExpertDirectory;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AppointmentExpertDirectoryRouteTest extends TestCase
{
    private function endpoint()
    {
        return Route::getRoutes()->getByName(
            'api.v1.admin.agricultural-appointment-experts.index'
        );
    }

    public function test_directory_route_exists(): void
    {
        $this->assertNotNull($this->endpoint());

        $this->assertSame(
            'api/v1/admin/agricultural-appointment-experts/{record}',
            $this->endpoint()->uri()
        );
    }

    public function test_directory_is_read_only(): void
    {
        $methods = $this->endpoint()->methods();

        $this->assertContains('GET', $methods);
        $this->assertNotContains('POST', $methods);
        $this->assertNotContains('DELETE', $methods);
    }

    public function test_directory_requires_authentication(): void
    {
        $this->assertContains(
            'auth:web',
            $this->endpoint()->gatherMiddleware()
        );
    }

    public function test_directory_requires_active_account(): void
    {
        $this->assertContains(
            'account.active',
            $this->endpoint()->gatherMiddleware()
        );
    }

    public function test_directory_requires_super_admin(): void
    {
        $this->assertContains(
            'role:super_admin',
            $this->endpoint()->gatherMiddleware()
        );
    }

    public function test_directory_preserves_admin_2fa(): void
    {
        $this->assertContains(
            'admin.2fa',
            $this->endpoint()->gatherMiddleware()
        );
    }

    public function test_directory_requires_secure_session(): void
    {
        $this->assertContains(
            'session.security',
            $this->endpoint()->gatherMiddleware()
        );
    }

    public function test_directory_disables_sensitive_caching(): void
    {
        $this->assertContains(
            'sensitive.no-cache',
            $this->endpoint()->gatherMiddleware()
        );
    }

    public function test_directory_service_is_resolvable(): void
    {
        $this->assertInstanceOf(
            AppointmentExpertDirectory::class,
            app(AppointmentExpertDirectory::class)
        );
    }
}