<?php

namespace Tests\Feature\Workforce;

use App\Modules\Organizations\Models\Organization;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Support\CreatesAuthenticationTestData;
use Tests\Support\CreatesWorkforceTestData;
use Tests\TestCase;

class AdminTeamApiTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesAuthenticationTestData;
    use CreatesWorkforceTestData;

    public function test_admin_can_create_team_add_member_and_end_membership(): void
    {
        $organization = $this->createTestOrganization();
        $department = $this->createTestDepartment($organization);
        $employee = $this->createTestEmployee($organization);
        $this->createTestDepartment($this->createTestOrganization());
        $this->createTestDepartment($organization, ['is_active' => false]);
        $this->signInAdmin(['teams.view', 'teams.create', 'teams.update']);
        $endpoint = $this->endpoint($organization);

        $this->getJson("{$endpoint}/departments")->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.public_id', $department->public_id);

        $team = $this->postJson($endpoint, [
            'department_public_id' => $department->public_id,
            'code' => 'FIELD-1',
            'name_ar' => 'الفريق الميداني',
            'name_en' => 'Field Team',
            'team_type' => 'field',
        ])->assertCreated()->json('data.public_id');

        $members = "{$endpoint}/{$team}/members";
        $data = [
            'employee_public_id' => $employee->public_id,
            'team_role' => 'leader',
            'joined_at' => today()->toDateString(),
        ];

        $member = $this->postJson($members, $data)->assertCreated()->json('data.id');
        $this->postJson($members, $data)->assertUnprocessable()->assertJsonValidationErrors('joined_at');
        $this->getJson($members)->assertOk()->assertJsonPath('data.data.0.employee.public_id', $employee->public_id);
        $this->patchJson("{$members}/{$member}/end", ['left_at' => today()->toDateString()])
            ->assertOk()->assertJsonPath('data.status', 'inactive');
    }

    public function test_team_membership_rejects_cross_organization_employees_and_missing_permissions(): void
    {
        $organization = $this->createTestOrganization();
        $team = $this->createTestTeam($this->createTestDepartment($organization));
        $employee = $this->createTestEmployee($this->createTestOrganization());
        $endpoint = $this->endpoint($organization)."/{$team->public_id}/members";

        $this->getJson($endpoint)->assertUnauthorized();
        $this->signInAdmin(['teams.view', 'teams.update']);
        $this->postJson($endpoint, [
            'employee_public_id' => $employee->public_id,
            'team_role' => 'member',
            'joined_at' => today()->toDateString(),
        ])->assertNotFound();
    }

    private function signInAdmin(array $permissions): void
    {
        $this->configureAuthenticationRequests();
        $user = $this->createAuthenticationUser();
        $this->postJson('/api/v1/auth/login', $this->loginCredentials($user))->assertOk();
        $role = Role::findOrCreate('admin', 'web');
        $user->assignRole($role);
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->createTwoFactorSettings($user);
    }

    private function endpoint(Organization $organization): string
    {
        return "/api/v1/admin/workforce/organizations/{$organization->public_id}/teams";
    }
}
