<?php

namespace Tests\Feature\Workforce;

use App\Modules\Workforce\Models\WorkLog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Support\CreatesAuthenticationTestData;
use Tests\Support\CreatesWorkforceTestData;
use Tests\TestCase;

class AdminWorkLogApiTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesAuthenticationTestData;
    use CreatesWorkforceTestData;

    public function test_admin_can_submit_and_approve_a_completed_work_log(): void
    {
        $organization = $this->createTestOrganization();
        $employee = $this->createTestEmployee($organization);
        $team = $this->createTestTeam($this->createTestDepartment($organization));
        $actor = $this->signInAdmin();
        $endpoint = "/api/v1/admin/workforce/organizations/{$organization->public_id}/employees/{$employee->public_id}/work-logs";
        $input = [
            'team_public_id' => $team->public_id,
            'work_type' => 'field',
            'started_at' => '2026-11-29T08:00:00+03:00',
            'ended_at' => '2026-11-29T16:00:00+03:00',
            'break_minutes' => 60,
        ];

        $id = $this->postJson($endpoint, $input)->assertCreated()
            ->assertJsonPath('data.status', 'draft')->assertJsonPath('data.worked_minutes', 420)
            ->json('data.public_id');
        $this->assertDatabaseHas('work_logs', ['public_id' => $id, 'started_at' => '2026-11-29 05:00:00']);

        $edit = collect($input)->except('team_public_id')->all();
        $this->putJson("{$endpoint}/{$id}", $edit)->assertOk()->assertJsonPath('data.team_id', $team->id);

        $this->postJson("{$endpoint}/{$id}/submit")->assertOk()->assertJsonPath('data.status', 'pending');
        $this->putJson("{$endpoint}/{$id}", $input)->assertUnprocessable();
        $this->postJson("{$endpoint}/{$id}/decision", ['status' => 'approved'])->assertOk()
            ->assertJsonPath('data.status', 'approved')->assertJsonPath('data.approved_by_user_id', $actor);
        $this->postJson("{$endpoint}/{$id}/decision", ['status' => 'approved'])->assertUnprocessable();
        $this->assertDatabaseHas('audit_logs', [
            'subject_type' => WorkLog::class, 'actor_user_id' => $actor, 'action' => 'approved',
        ]);
    }

    public function test_cross_organization_team_and_employee_are_rejected(): void
    {
        $organization = $this->createTestOrganization();
        $employee = $this->createTestEmployee($organization);
        $other = $this->createTestOrganization();
        $team = $this->createTestTeam($this->createTestDepartment($other));
        $this->signInAdmin();

        $this->getJson("/api/v1/admin/workforce/organizations/{$other->public_id}/employees/{$employee->public_id}/work-logs")
            ->assertNotFound();
        $this->postJson("/api/v1/admin/workforce/organizations/{$organization->public_id}/employees/{$employee->public_id}/work-logs", [
            'team_public_id' => $team->public_id,
            'work_type' => 'field',
            'started_at' => '2026-11-29T08:00:00Z',
            'break_minutes' => 0,
        ])->assertNotFound();
    }

    private function signInAdmin(): int
    {
        $this->configureAuthenticationRequests();
        $user = $this->createAuthenticationUser();
        $this->postJson('/api/v1/auth/login', $this->loginCredentials($user))->assertOk();
        $user->assignRole(Role::findOrCreate('admin', 'web'));
        foreach (['view', 'create', 'update', 'approve'] as $action) {
            $user->givePermissionTo(Permission::findOrCreate("work_logs.{$action}", 'web'));
        }
        $this->createTwoFactorSettings($user);

        return $user->id;
    }
}
