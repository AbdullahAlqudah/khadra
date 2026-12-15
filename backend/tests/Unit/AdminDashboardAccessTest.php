<?php

namespace Tests\Unit;

use App\Models\User;
use App\Modules\Reporting\Services\AdminDashboardAccess;
use Mockery;
use Tests\TestCase;

class AdminDashboardAccessTest extends TestCase
{
    private function actor(
        string $role,
        array $permissions
    ): User {
        $actor = Mockery::mock(User::class);

        $actor->shouldReceive('hasRole')
            ->andReturnUsing(
                fn ($requested): bool => $requested === $role
            );

        $actor->shouldReceive('can')
            ->andReturnUsing(
                fn ($permission): bool =>
                    in_array($permission, $permissions, true)
            );

        return $actor;
    }

    public function test_dashboard_permission_is_required(): void
    {
        $actor = $this->actor('admin', ['users.view']);

        $access = new AdminDashboardAccess();

        $this->assertSame([], $access->visibleSections($actor));
    }

    public function test_admin_only_sees_authorized_sections(): void
    {
        $actor = $this->actor('admin', [
            'dashboard.admin',
            'users.view',
            'partners.view',
        ]);

        $access = new AdminDashboardAccess();

        $this->assertSame(
            ['users', 'partners'],
            $access->visibleSections($actor)
        );

        $this->assertFalse($access->allows($actor, 'organizations'));
        $this->assertFalse($access->allows($actor, 'verification'));
        $this->assertFalse($access->allows($actor, 'workforce'));
    }

    public function test_workforce_requires_both_permissions(): void
    {
        $access = new AdminDashboardAccess();

        $restricted = $this->actor('admin', [
            'dashboard.admin',
            'employees.view',
        ]);

        $allowed = $this->actor('admin', [
            'dashboard.admin',
            'employees.view',
            'organizations.view',
        ]);

        $this->assertFalse(
            $access->allows($restricted, 'workforce')
        );

        $this->assertTrue(
            $access->allows($allowed, 'workforce')
        );
    }

    public function test_customer_cannot_access_admin_sections(): void
    {
        $actor = $this->actor('customer', [
            'dashboard.admin',
            'users.view',
        ]);

        $access = new AdminDashboardAccess();

        $this->assertSame([], $access->visibleSections($actor));
    }

    public function test_super_admin_can_access_known_sections(): void
    {
        $actor = $this->actor('super_admin', [
            'dashboard.admin',
        ]);

        $access = new AdminDashboardAccess();

        $this->assertSame(
            AdminDashboardAccess::SECTIONS,
            $access->visibleSections($actor)
        );

        $this->assertFalse(
            $access->allows($actor, 'unknown_section')
        );
    }
}