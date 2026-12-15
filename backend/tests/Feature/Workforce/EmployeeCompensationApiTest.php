<?php

namespace Tests\Feature\Workforce;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Workforce\Models\Employee;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Support\CreatesAuthenticationTestData;
use Tests\Support\CreatesWorkforceTestData;
use Tests\TestCase;

class EmployeeCompensationApiTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesAuthenticationTestData;
    use CreatesWorkforceTestData;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureAuthenticationRequests();
    }

    private function authenticateAdmin(
        array $permissions = [],
        bool $enableTwoFactor = true
    ): User {
        $user = $this->createAuthenticationUser();

        $this->postJson(
            '/api/v1/auth/login',
            $this->loginCredentials($user)
        )->assertOk();

        $role = Role::findOrCreate('admin', 'web');

        $user->assignRole($role);

        foreach ($permissions as $permissionName) {
            $permission = Permission::findOrCreate(
                $permissionName,
                'web'
            );

            $role->givePermissionTo($permission);
        }

        if ($enableTwoFactor) {
            $this->createTwoFactorSettings($user);
        }

        return $user;
    }

    private function createContext(): array
    {
        $organization = $this->createTestOrganization();

        $employee = $this->createTestEmployee($organization);

        return [
            'organization' => $organization,
            'employee' => $employee,
        ];
    }

    private function endpoint(
        Organization $organization,
        Employee $employee
    ): string {
        return '/api/v1/admin/workforce/organizations/'
            . $organization->public_id
            . '/employees/'
            . $employee->public_id
            . '/compensations';
    }

    private function compensationData(
        array $attributes = []
    ): array {
        return array_merge([
            'currency_id' => $this->createTestCurrency(),
            'compensation_type' => 'salary',
            'base_amount' => '500.000',
            'payment_frequency' => 'monthly',
            'effective_from' => today()->toDateString(),
            'effective_until' => null,
            'notes' => 'API test compensation',
        ], $attributes);
    }

    public function test_guest_cannot_access_compensations(): void
    {
        $context = $this->createContext();

        $this->getJson(
            $this->endpoint(
                $context['organization'],
                $context['employee']
            )
        )->assertUnauthorized();
    }

    public function test_admin_without_two_factor_is_blocked(): void
    {
        $context = $this->createContext();

        $this->authenticateAdmin(
            ['employees.view'],
            false
        );

        $response = $this->getJson(
            $this->endpoint(
                $context['organization'],
                $context['employee']
            )
        );

        $response
            ->assertForbidden()
            ->assertJsonPath(
                'code',
                'TWO_FACTOR_ENROLLMENT_REQUIRED'
            );

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control', '')
        );
    }

    public function test_admin_without_permission_cannot_access_compensations(): void
    {
        $context = $this->createContext();

        $this->authenticateAdmin([]);

        $this->getJson(
            $this->endpoint(
                $context['organization'],
                $context['employee']
            )
        )->assertForbidden();
    }

    public function test_admin_with_view_permission_can_list_and_show_compensations(): void
    {
        $context = $this->createContext();

        $this->authenticateAdmin([
            'employees.view',
        ]);

        $compensation = $this->createTestCompensation(
            $context['employee']
        );

        $endpoint = $this->endpoint(
            $context['organization'],
            $context['employee']
        );

        $this->getJson($endpoint)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1);

        $this->getJson(
            $endpoint . '/' . $compensation->id
        )
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $compensation->id);
    }

    public function test_admin_with_create_permission_can_create_compensation(): void
    {
        $context = $this->createContext();

        $this->authenticateAdmin([
            'employees.view',
            'employees.create',
        ]);

        $response = $this->postJson(
            $this->endpoint(
                $context['organization'],
                $context['employee']
            ),
            $this->compensationData([
                'base_amount' => '725.000',
            ])
        );

        $response
            ->assertCreated()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('employee_compensations', [
            'employee_id' => $context['employee']->id,
            'compensation_type' => 'salary',
            'base_amount' => '725.000',
            'approved_by_user_id' => null,
        ]);
    }

    public function test_admin_with_update_permission_can_update_pending_compensation(): void
    {
        $context = $this->createContext();

        $this->authenticateAdmin([
            'employees.view',
            'employees.update',
        ]);

        $compensation = $this->createTestCompensation(
            $context['employee']
        );

        $this->putJson(
            $this->endpoint(
                $context['organization'],
                $context['employee']
            ) . '/' . $compensation->id,
            $this->compensationData([
                'base_amount' => '800.000',
                'effective_from' => today()->subWeek()->toDateString(),
            ])
        )
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('employee_compensations', [
            'id' => $compensation->id,
            'base_amount' => '800.000',
            'approved_by_user_id' => null,
        ]);
    }

    public function test_admin_with_approve_permission_can_approve_compensation(): void
    {
        $context = $this->createContext();

        $admin = $this->authenticateAdmin([
            'employees.view',
            'employees.approve',
        ]);

        $compensation = $this->createTestCompensation(
            $context['employee']
        );

        $this->postJson(
            $this->endpoint(
                $context['organization'],
                $context['employee']
            ) . '/' . $compensation->id . '/approve'
        )
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('employee_compensations', [
            'id' => $compensation->id,
            'approved_by_user_id' => $admin->id,
        ]);
    }

    public function test_admin_cannot_access_employee_from_another_organization(): void
    {
        $firstOrganization = $this->createTestOrganization();

        $secondOrganization = $this->createTestOrganization();

        $employee = $this->createTestEmployee(
            $secondOrganization
        );

        $this->authenticateAdmin([
            'employees.view',
        ]);

        $this->getJson(
            $this->endpoint(
                $firstOrganization,
                $employee
            )
        )->assertNotFound();
    }
}
