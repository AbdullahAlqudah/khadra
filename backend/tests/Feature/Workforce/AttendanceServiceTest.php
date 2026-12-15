<?php

namespace Tests\Feature\Workforce;

use App\Modules\Workforce\Services\AdminAttendanceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\CreatesWorkforceTestData;
use Tests\TestCase;
use App\Modules\Workforce\Enums\AttendanceStatus;

class AttendanceServiceTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesWorkforceTestData;

    private AdminAttendanceService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(AdminAttendanceService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function context(): array
    {
        $organization = $this->createTestOrganization();
        $employee = $this->createTestEmployee($organization);

        return compact('organization', 'employee');
    }

    public function test_attendance_can_be_checked_in(): void
    {
        Carbon::setTestNow(now()->startOfDay()->setTime(8, 30));

        $context = $this->context();

        $shift = $this->createTestShift(
            $context['organization']
        );

        $this->createTestSchedule(
            $context['employee'],
            $shift
        );

        $attendance = $this->service->checkIn(
            $context['organization']->public_id,
            $context['employee']->public_id,
            [
                'work_date' => today()->toDateString(),
                'latitude' => 32.3333,
                'longitude' => 35.7517,
                'source' => 'manual',
            ]
        );

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendance->id,
            'employee_id' => $context['employee']->id,
            'status' => 'pending',
            'source' => 'manual',
        ]);
    }

    public function test_duplicate_check_in_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-29 08:30:00', 'UTC'));
        $context = $this->context();

        $shift = $this->createTestShift(
            $context['organization']
        );

        $this->createTestSchedule(
            $context['employee'],
            $shift
        );

        $data = [
            'work_date' => today()->toDateString(),
        ];

        $this->service->checkIn(
            $context['organization']->public_id,
            $context['employee']->public_id,
            $data
        );

        $this->expectException(ValidationException::class);

        $this->service->checkIn(
            $context['organization']->public_id,
            $context['employee']->public_id,
            $data
        );
    }

    public function test_check_in_requires_working_schedule(): void
    {
        $context = $this->context();

        $this->expectException(ValidationException::class);

        $this->service->checkIn(
            $context['organization']->public_id,
            $context['employee']->public_id,
            [
                'work_date' => today()->toDateString(),
            ]
        );
    }

    public function test_current_punch_cannot_use_a_future_scheduled_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-29 08:30:00', 'UTC'));
        $context = $this->context();
        $shift = $this->createTestShift($context['organization']);
        $this->createTestSchedule($context['employee'], $shift, [
            'work_date' => '2026-11-30',
            'scheduled_start_at' => '2026-11-30 05:00:00',
            'scheduled_end_at' => '2026-11-30 13:00:00',
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Check-in must use the current local work date');

        $this->service->checkIn($context['organization']->public_id, $context['employee']->public_id, [
            'work_date' => '2026-11-30',
        ]);
    }

    public function test_overnight_schedule_can_be_used_after_local_midnight(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-29 22:00:00', 'UTC'));
        $context = $this->context();
        $shift = $this->createTestShift($context['organization'], ['crosses_midnight' => true]);
        $this->createTestSchedule($context['employee'], $shift, [
            'work_date' => '2026-11-29',
            'scheduled_start_at' => '2026-11-29 19:00:00',
            'scheduled_end_at' => '2026-11-30 03:00:00',
        ]);

        $record = $this->service->checkIn($context['organization']->public_id, $context['employee']->public_id, [
            'work_date' => '2026-11-29',
        ]);

        $this->assertSame('2026-11-29', $record->work_date);
        $this->assertSame('2026-11-29 22:00:00', $record->check_in_at);
        $this->assertSame(170, $record->late_minutes);
    }

    public function test_check_out_calculates_worked_and_overtime_minutes(): void
    {
        Carbon::setTestNow(now()->startOfDay()->setTime(8, 30));

        $context = $this->context();

        $shift = $this->createTestShift(
            $context['organization']
        );

        $this->createTestSchedule(
            $context['employee'],
            $shift
        );

        $attendance = $this->service->checkIn(
            $context['organization']->public_id,
            $context['employee']->public_id,
            [
                'work_date' => today()->toDateString(),
            ]
        );

        Carbon::setTestNow(today()->setTime(17, 0));

        $result = $this->service->checkOut(
            $context['organization']->public_id,
            $context['employee']->public_id,
            $attendance->id,
            [
                'break_minutes' => 60,
            ]
        );

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendance->id,
            'break_minutes' => 60,
            'worked_minutes' => 450,
            'overtime_minutes' => 60,
            'late_minutes' => 20,
        ]);
    }

    public function test_attendance_cannot_be_checked_out_twice(): void
    {
        Carbon::setTestNow(now()->startOfDay()->setTime(8, 30));

        $context = $this->context();

        $shift = $this->createTestShift(
            $context['organization']
        );

        $this->createTestSchedule(
            $context['employee'],
            $shift
        );

        $attendance = $this->service->checkIn(
            $context['organization']->public_id,
            $context['employee']->public_id,
            [
                'work_date' => today()->toDateString(),
            ]
        );

        Carbon::setTestNow(today()->setTime(17, 0));

        $data = ['break_minutes' => 60];

        $this->service->checkOut(
            $context['organization']->public_id,
            $context['employee']->public_id,
            $attendance->id,
            $data
        );

        $this->expectException(ValidationException::class);

        $this->service->checkOut(
            $context['organization']->public_id,
            $context['employee']->public_id,
            $attendance->id,
            $data
        );
    }

    public function test_attendance_index_can_filter_records(): void
    {
        $context = $this->context();

        $this->createTestAttendance(
            $context['employee'],
            ['status' => 'pending']
        );

        $result = $this->service->index(
            $context['organization']->public_id,
            $context['employee']->public_id,
            ['status' => 'pending']
        );

        $this->assertCount(1, $result['items']);
        $this->assertEquals(1, $result['meta']['total']);
    }

    public function test_employee_from_another_organization_is_not_accessible(): void
    {
        $firstOrganization = $this->createTestOrganization();

        $secondOrganization = $this->createTestOrganization();

        $employee = $this->createTestEmployee(
            $secondOrganization
        );

        $this->expectException(NotFoundHttpException::class);

        $this->service->index(
            $firstOrganization->public_id,
            $employee->public_id
        );
    }

public function test_completed_attendance_can_be_approved(): void
{
    $context = $this->context();

    $attendance = $this->createTestAttendance(
        $context['employee']
    );

    $admin = $this->createTestUser();

    $result = $this->service->approve(
        $context['organization']->public_id,
        $context['employee']->public_id,
        $attendance->id,
        $admin->id
    );

    $this->assertEquals(
        AttendanceStatus::Approved->value,
        $result->status
    );

    $this->assertDatabaseHas('attendance_records', [
        'id' => $attendance->id,
        'status' => 'approved',
        'approved_by_user_id' => $admin->id,
    ]);

    $this->assertNotNull($result->approved_at);
}

public function test_completed_attendance_can_be_rejected(): void
{
    $context = $this->context();

    $attendance = $this->createTestAttendance(
        $context['employee']
    );

    $result = $this->service->reject(
        $context['organization']->public_id,
        $context['employee']->public_id,
        $attendance->id
    );

    $this->assertEquals('rejected', $result->status);

    $this->assertDatabaseHas('attendance_records', [
        'id' => $attendance->id,
        'status' => 'rejected',
    ]);
}

public function test_attendance_without_checkout_cannot_be_approved(): void
{
    $context = $this->context();

    $attendance = $this->createTestAttendance(
        $context['employee'],
        ['check_out_at' => null]
    );

    $admin = $this->createTestUser();

    $this->expectException(ValidationException::class);

    $this->service->approve(
        $context['organization']->public_id,
        $context['employee']->public_id,
        $attendance->id,
        $admin->id
    );
}

public function test_attendance_cannot_be_approved_twice(): void
{
    $context = $this->context();

    $attendance = $this->createTestAttendance(
        $context['employee']
    );

    $admin = $this->createTestUser();

    $this->service->approve(
        $context['organization']->public_id,
        $context['employee']->public_id,
        $attendance->id,
        $admin->id
    );

    $this->expectException(ValidationException::class);

    $this->service->approve(
        $context['organization']->public_id,
        $context['employee']->public_id,
        $attendance->id,
        $admin->id
    );
}

public function test_rejected_attendance_cannot_be_approved(): void
{
    $context = $this->context();

    $attendance = $this->createTestAttendance(
        $context['employee']
    );

    $this->service->reject(
        $context['organization']->public_id,
        $context['employee']->public_id,
        $attendance->id
    );

    $admin = $this->createTestUser();

    $this->expectException(ValidationException::class);

    $this->service->approve(
        $context['organization']->public_id,
        $context['employee']->public_id,
        $attendance->id,
        $admin->id
    );
}

}
