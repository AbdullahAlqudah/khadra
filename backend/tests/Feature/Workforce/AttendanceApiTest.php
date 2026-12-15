<?php
namespace Tests\Feature\Workforce;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Workforce\Models\Employee;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Support\CreatesAuthenticationTestData;
use Tests\Support\CreatesWorkforceTestData;
use Tests\TestCase;

class AttendanceApiTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesAuthenticationTestData;
    use CreatesWorkforceTestData;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureAuthenticationRequests();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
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

        $shift = $this->createTestShift($organization);

        $schedule = $this->createTestSchedule(
            $employee,
            $shift
        );

        return [
            'organization' => $organization,
            'employee' => $employee,
            'shift' => $shift,
            'schedule' => $schedule,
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
            . '/attendance';
    }

    public function test_guest_cannot_access_attendance(): void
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

        $this->authenticateAdmin([
            'attendance.view',
        ], false);

        $this->getJson(
            $this->endpoint(
                $context['organization'],
                $context['employee']
            )
        )
            ->assertForbidden()
            ->assertJsonPath(
                'code',
                'TWO_FACTOR_ENROLLMENT_REQUIRED'
            );
    }

    public function test_admin_without_permission_cannot_access_attendance(): void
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

    public function test_admin_with_view_permission_can_list_and_show_attendance(): void
    {
        $context = $this->createContext();

        $this->authenticateAdmin([
            'attendance.view',
        ]);

        $attendance = $this->createTestAttendance(
            $context['employee'],
            [
                'employee_schedule_id' => $context['schedule']->id,
                'status' => 'pending',
            ]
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
            $endpoint . '/' . $attendance->id
        )
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $attendance->id);
    }

    public function test_admin_with_create_permission_can_check_in_employee(): void
    {
        Carbon::setTestNow(today()->setTime(8, 30));

        $context = $this->createContext();

        $admin = $this->authenticateAdmin([
            'attendance.view',
            'attendance.create',
        ]);

        $response = $this->postJson(
            $this->endpoint(
                $context['organization'],
                $context['employee']
            ) . '/check-in',
            [
                'work_date' => today()->toDateString(),
                'latitude' => 32.3333,
                'longitude' => 35.7517,
                'source' => 'manual',
                'notes' => 'API attendance test',
            ]
        );

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonMissingPath('data.check_in_latitude')
            ->assertJsonMissingPath('data.check_in_longitude');

        $this->assertDatabaseHas('attendance_records', [
            'employee_id' => $context['employee']->id,
            'employee_schedule_id' => $context['schedule']->id,
            'status' => 'pending',
            'source' => 'manual',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'organization_id' => $context['organization']->id,
            'subject_id' => $response->json('data.id'),
            'actor_user_id' => $admin->id,
            'action' => 'checked_in',
        ]);
    }

    public function test_admin_with_update_permission_can_check_out_employee(): void
    {
        Carbon::setTestNow(today()->setTime(8, 30));

        $context = $this->createContext();

        $attendance = $this->createTestAttendance(
            $context['employee'],
            [
                'employee_schedule_id' => $context['schedule']->id,
                'work_date' => today(),
                'check_in_at' => now(),
                'check_out_at' => null,
                'status' => 'pending',
            ]
        );

        $this->authenticateAdmin([
            'attendance.view',
            'attendance.update',
        ]);

        Carbon::setTestNow(today()->setTime(17, 0));

        $this->postJson(
            $this->endpoint(
                $context['organization'],
                $context['employee']
            ) . '/' . $attendance->id . '/check-out',
            [
                'break_minutes' => 60,
                'latitude' => 32.3333,
                'longitude' => 35.7517,
            ]
        )
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendance->id,
            'break_minutes' => 60,
            'check_out_at' => now()->toDateTimeString(),
        ]);
    }

    public function test_admin_with_approval_permission_can_approve_completed_attendance(): void
    {
        $context = $this->createContext();
        $attendance = $this->createTestAttendance($context['employee']);
        $admin = $this->authenticateAdmin(['attendance.view', 'attendance.approve']);

        $this->postJson(
            $this->endpoint($context['organization'], $context['employee'])."/{$attendance->id}/approve"
        )->assertOk()->assertJsonPath('data.status', 'approved');

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendance->id,
            'status' => 'approved',
            'approved_by_user_id' => $admin->id,
        ]);
    }

    public function test_admin_with_approval_permission_can_reject_attendance(): void
    {
        $context = $this->createContext();
        $attendance = $this->createTestAttendance($context['employee']);
        $admin = $this->authenticateAdmin(['attendance.view', 'attendance.approve']);

        $endpoint = $this->endpoint($context['organization'], $context['employee'])."/{$attendance->id}/reject";
        $this->postJson($endpoint)->assertUnprocessable()->assertJsonValidationErrors(['reason']);
        $this->postJson($endpoint, ['reason' => 'Incorrect shift'])
            ->assertOk()->assertJsonPath('data.status', 'rejected');

        $audit = \App\Shared\Models\Audit\AuditLog::query()
            ->where('actor_user_id', $admin->id)
            ->where('subject_id', $attendance->id)
            ->where('action', 'rejected')
            ->firstOrFail();
        $this->assertSame(['reason' => 'Incorrect shift'], $audit->metadata);
    }

    public function test_attendance_decisions_require_approval_permission(): void
    {
        $context = $this->createContext();
        $attendance = $this->createTestAttendance($context['employee']);
        $this->authenticateAdmin(['attendance.view']);

        $endpoint = $this->endpoint($context['organization'], $context['employee']);
        $this->postJson("{$endpoint}/{$attendance->id}/approve")->assertForbidden();
        $this->postJson("{$endpoint}/{$attendance->id}/reject")->assertForbidden();
    }

    public function test_admin_cannot_access_employee_from_another_organization(): void
    {
        $firstOrganization = $this->createTestOrganization();

        $secondOrganization = $this->createTestOrganization();

        $employee = $this->createTestEmployee(
            $secondOrganization
        );

        $this->authenticateAdmin([
            'attendance.view',
        ]);

        $this->getJson(
            $this->endpoint(
                $firstOrganization,
                $employee
            )
        )->assertNotFound();
    }
}
