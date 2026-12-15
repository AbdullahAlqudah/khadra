<?php

namespace Tests\Support;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Workforce\Models\Department;
use App\Modules\Workforce\Models\Position;
use App\Modules\Workforce\Models\Employee;
use App\Modules\Workforce\Models\EmployeeAssignment;
use App\Modules\Workforce\Models\EmployeeCompensation;
use App\Modules\Workforce\Models\Team;
use App\Modules\Workforce\Models\TeamMember;
use App\Modules\Workforce\Models\Shift;
use App\Modules\Workforce\Models\EmployeeSchedule;
use App\Modules\Workforce\Models\AttendanceRecord;
use App\Modules\Workforce\Models\WorkLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait CreatesWorkforceTestData
{
    use CreatesBusinessTestData;

    protected function createTestDepartment(
        Organization $organization,
        array $attributes = []
    ): Department {
        $department = new Department();

        $department->forceFill(array_merge([
            'organization_id' => $organization->id,
            'parent_id' => null,
            'code' => 'DEP-' . Str::ulid(),
            'name_ar' => 'قسم تجريبي',
            'name_en' => 'Test Department',
            'is_active' => true,
        ], $attributes))->save();

        return $department;
    }

    protected function createTestPosition(
        Department $department,
        array $attributes = []
    ): Position {
        $position = new Position();

        $position->forceFill(array_merge([
            'department_id' => $department->id,
            'code' => 'POS-' . Str::ulid(),
            'title_ar' => 'موظف تجريبي',
            'title_en' => 'Test Position',
            'is_managerial' => false,
            'is_active' => true,
        ], $attributes))->save();

        return $position;
    }

    protected function createTestEmployee(
        Organization $organization,
        array $attributes = []
    ): Employee {
        $user = $this->createTestUser();

        $membership = $this->createTestMembership(
            $organization,
            $user
        );

        $employee = new Employee();

        $employee->forceFill(array_merge([
            'organization_member_id' => $membership->id,
            'employee_number' => 'EMP-' . Str::ulid(),
            'employment_type' => 'full_time',
            'hire_date' => today()->subMonth(),
            'status' => 'active',
        ], $attributes))->save();

        return $employee;
    }

    protected function createTestAssignment(
        Employee $employee,
        Position $position,
        array $attributes = []
    ): EmployeeAssignment {
        $assignment = new EmployeeAssignment();

        $assignment->forceFill(array_merge([
            'employee_id' => $employee->id,
            'position_id' => $position->id,
            'branch_id' => null,
            'manager_employee_id' => null,
            'starts_at' => today()->subWeek(),
            'ends_at' => null,
            'is_primary' => true,
            'status' => 'active',
        ], $attributes))->save();

        return $assignment;
    }

    protected function createTestCurrency(): int
    {
        $existing = DB::table('currencies')
            ->where('code', 'JOD')
            ->first();

        if ($existing !== null) {
            return (int) $existing->id;
        }

        return DB::table('currencies')->insertGetId([
            'code' => 'JOD',
            'name_ar' => 'دينار أردني',
            'name_en' => 'Jordanian Dinar',
            'symbol' => 'JD',
            'decimal_places' => 3,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function createTestCompensation(
        Employee $employee,
        array $attributes = []
    ): EmployeeCompensation {
        $compensation = new EmployeeCompensation();

        $compensation->forceFill(array_merge([
            'employee_id' => $employee->id,
            'currency_id' => $this->createTestCurrency(),
            'compensation_type' => 'salary',
            'base_amount' => '500.000',
            'payment_frequency' => 'monthly',
            'effective_from' => today()->subWeek(),
            'effective_until' => null,
            'approved_by_user_id' => null,
        ], $attributes))->save();

        return $compensation;
    }

    protected function createTestTeam(
        Department $department,
        array $attributes = []
    ): Team {
        $team = new Team();

        $team->forceFill(array_merge([
            'department_id' => $department->id,
            'branch_id' => null,
            'code' => 'TEAM-' . Str::ulid(),
            'name_ar' => 'فريق تجريبي',
            'name_en' => 'Test Team',
            'team_type' => 'operational',
            'status' => 'active',
        ], $attributes))->save();

        return $team;
    }

    protected function createTestTeamMember(
        Team $team,
        Employee $employee,
        array $attributes = []
    ): TeamMember {
        $member = new TeamMember();

        $member->forceFill(array_merge([
            'team_id' => $team->id,
            'employee_id' => $employee->id,
            'team_role' => 'member',
            'joined_at' => today()->subWeek(),
            'left_at' => null,
            'status' => 'active',
        ], $attributes))->save();

        return $member;
    }

    protected function createTestShift(
        Organization $organization,
        array $attributes = []
    ): Shift {
        $shift = new Shift();

        $shift->forceFill(array_merge([
            'organization_id' => $organization->id,
            'code' => 'SHIFT-' . Str::ulid(),
            'name_ar' => 'وردية صباحية',
            'name_en' => 'Morning Shift',
            'start_time' => '08:00:00',
            'end_time' => '16:00:00',
            'timezone' => 'Asia/Amman',
            'break_minutes' => 60,
            'grace_period_minutes' => 10,
            'crosses_midnight' => false,
            'is_active' => true,
        ], $attributes))->save();

        return $shift;
    }

    protected function createTestSchedule(
        Employee $employee,
        Shift $shift,
        array $attributes = []
    ): EmployeeSchedule {
        $schedule = new EmployeeSchedule();

        $schedule->forceFill(array_merge([
            'employee_id' => $employee->id,
            'shift_id' => $shift->id,
            'branch_id' => null,
            'work_date' => today(),
            'scheduled_start_at' =>
            today()->setTime(8, 0),
            'scheduled_end_at' =>
            today()->setTime(16, 0),
            'break_minutes' => 60,
            'schedule_type' => 'working_day',
            'status' => 'scheduled',
        ], $attributes))->save();

        return $schedule;
    }

    protected function createTestAttendance(
        Employee $employee,
        array $attributes = []
    ): AttendanceRecord {
        $attendance = new AttendanceRecord();

        $attendance->forceFill(array_merge([
            'employee_id' => $employee->id,
            'employee_schedule_id' => null,
            'work_date' => today()->subDay(),
            'check_in_at' =>
            today()->subDay()->setTime(8, 0),
            'check_out_at' =>
            today()->subDay()->setTime(16, 0),
            'break_minutes' => 60,
            'worked_minutes' => 420,
            'overtime_minutes' => 0,
            'late_minutes' => 0,
            'status' => 'pending',
            'source' => 'manual',
        ], $attributes))->save();

        return $attendance;
    }

    protected function createTestWorkLog(
        Employee $employee,
        array $attributes = []
    ): WorkLog {
        $workLog = new WorkLog();

        $workLog->forceFill(array_merge([
            'employee_id' => $employee->id,
            'team_id' => null,
            'attendance_record_id' => null,
            'work_type' => 'general',
            'reference_type' => null,
            'reference_id' => null,
            'started_at' =>
            today()->subDay()->setTime(8, 0),
            'ended_at' =>
            today()->subDay()->setTime(12, 0),
            'break_minutes' => 30,
            'worked_minutes' => 210,
            'status' => 'draft',
        ], $attributes))->save();

        return $workLog;
    }
}
