<?php
namespace Tests\Feature\Workforce;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Workforce\Models\Shift;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Support\CreatesAuthenticationTestData;
use Tests\Support\CreatesWorkforceTestData;
use Tests\TestCase;

class ShiftApiTest extends TestCase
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
        array $permissions = []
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

        $this->createTwoFactorSettings($user);

        return $user;
    }

    private function createContext(): array
    {
        $organization = $this->createTestOrganization();

        return [
            'organization' => $organization,
        ];
    }

    private function endpoint(Organization $organization): string
    {
        return '/api/v1/admin/workforce/organizations/'
            . $organization->public_id
            . '/shifts';
    }

    private function shiftData(array $attributes = []): array
    {
        return array_merge([
            'code' => 'API-SHIFT',
            'name_ar' => 'وردية اختبار',
            'name_en' => 'API Test Shift',
            'start_time' => '08:00',
            'end_time' => '16:00',
            'timezone' => 'Asia/Amman',
            'break_minutes' => 60,
            'grace_period_minutes' => 10,
            'crosses_midnight' => false,
        ], $attributes);
    }

    public function test_guest_cannot_access_shifts(): void
    {
        $context = $this->createContext();

        $this->getJson(
            $this->endpoint($context['organization'])
        )->assertUnauthorized();
    }

    public function test_admin_without_permission_cannot_access_shifts(): void
    {
        $context = $this->createContext();

        $this->authenticateAdmin([]);

        $this->getJson(
            $this->endpoint($context['organization'])
        )->assertForbidden();
    }

    public function test_admin_can_list_and_show_shifts(): void
    {
        $context = $this->createContext();

        $this->authenticateAdmin([
            'shifts.view',
        ]);

        $shift = $this->createTestShift(
            $context['organization']
        );

        $endpoint = $this->endpoint(
            $context['organization']
        );

        $this->getJson($endpoint)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1);

        $this->getJson(
            $endpoint . '/' . $shift->id
        )
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $shift->id);
    }

    public function test_admin_can_create_shift(): void
    {
        $context = $this->createContext();

        $this->authenticateAdmin([
            'shifts.view',
            'shifts.create',
        ]);

        $this->postJson(
            $this->endpoint($context['organization']),
            $this->shiftData()
        )
            ->assertCreated()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('shifts', [
            'organization_id' => $context['organization']->id,
            'code' => 'API-SHIFT',
            'name_en' => 'API Test Shift',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_update_shift(): void
    {
        $context = $this->createContext();

        $this->authenticateAdmin([
            'shifts.view',
            'shifts.update',
        ]);

        $shift = $this->createTestShift(
            $context['organization']
        );

        $this->putJson(
            $this->endpoint($context['organization'])
                . '/' . $shift->id,
            $this->shiftData([
                'code' => 'UPDATED-API',
                'name_en' => 'Updated API Shift',
                'start_time' => '09:00',
                'end_time' => '17:00',
            ])
        )
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('shifts', [
            'id' => $shift->id,
            'code' => 'UPDATED-API',
            'name_en' => 'Updated API Shift',
        ]);
    }

    public function test_admin_can_change_shift_status(): void
    {
        $context = $this->createContext();

        $this->authenticateAdmin([
            'shifts.view',
            'shifts.update',
        ]);

        $shift = $this->createTestShift(
            $context['organization']
        );

        $this->patchJson(
            $this->endpoint($context['organization'])
                . '/' . $shift->id . '/status',
            ['is_active' => false]
        )
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('shifts', [
            'id' => $shift->id,
            'is_active' => false,
        ]);
    }

    public function test_admin_cannot_access_shift_from_another_organization(): void
    {
        $firstOrganization = $this->createTestOrganization();

        $secondOrganization = $this->createTestOrganization();

        $shift = $this->createTestShift(
            $secondOrganization
        );

        $this->authenticateAdmin([
            'shifts.view',
        ]);

        $this->getJson(
            $this->endpoint($firstOrganization)
                . '/' . $shift->id
        )->assertNotFound();
    }

    public function test_invalid_shift_data_is_rejected(): void
    {
        $context = $this->createContext();

        $this->authenticateAdmin([
            'shifts.view',
            'shifts.create',
        ]);

        $this->postJson(
            $this->endpoint($context['organization']),
            $this->shiftData([
                'start_time' => '08:00',
                'end_time' => '16:00',
                'crosses_midnight' => true,
            ])
        )->assertUnprocessable()
            ->assertJsonValidationErrors('end_time');
    }
}
