<?php

namespace Tests\Feature\Workforce;

use App\Modules\Workforce\Services\AdminShiftService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesWorkforceTestData;
use Tests\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ShiftServiceTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesWorkforceTestData;

    private AdminShiftService $service;

    private object $organization;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(AdminShiftService::class);
        $this->organization = $this->createTestOrganization();
    }

    private function organizationPublicId(): string
    {
        return $this->organization->public_id;
    }

    private function shiftData(array $attributes = []): array
    {
        return array_merge([
            'code' => 'TEST-SHIFT',
            'name_ar' => 'وردية تجريبية',
            'name_en' => 'Test Shift',
            'start_time' => '08:00',
            'end_time' => '16:00',
            'timezone' => 'Asia/Amman',
            'break_minutes' => 60,
            'grace_period_minutes' => 10,
            'crosses_midnight' => false,
        ], $attributes);
    }

    public function test_shift_can_be_created(): void
    {
        $shift = $this->service->store(
            $this->organizationPublicId(),
            $this->shiftData()
        );

        $this->assertSame('TEST-SHIFT', $shift->code);
        $this->assertSame('Test Shift', $shift->name_en);
        $this->assertTrue((bool) $shift->is_active);

        $this->assertDatabaseHas('shifts', [
            'id' => $shift->id,
            'organization_id' => $this->organization->id,
            'code' => 'TEST-SHIFT',
        ]);
    }

    public function test_shift_can_be_retrieved(): void
    {
        $shift = $this->createTestShift(
            $this->organization
        );

        $result = $this->service->show(
            $this->organizationPublicId(),
            $shift->id
        );

        $this->assertSame($shift->id, $result->id);
    }

    public function test_shift_can_be_updated(): void
    {
        $shift = $this->createTestShift(
            $this->organization
        );

        $updated = $this->service->update(
            $this->organizationPublicId(),
            $shift->id,
            $this->shiftData([
                'code' => 'UPDATED-SHIFT',
                'name_en' => 'Updated Shift',
                'start_time' => '09:00',
                'end_time' => '17:00',
            ])
        );

        $this->assertSame('UPDATED-SHIFT', $updated->code);
        $this->assertSame('Updated Shift', $updated->name_en);

        $this->assertDatabaseHas('shifts', [
            'id' => $shift->id,
            'code' => 'UPDATED-SHIFT',
        ]);
    }

    public function test_shift_can_be_deactivated(): void
    {
        $shift = $this->createTestShift(
            $this->organization
        );

        $updated = $this->service->changeStatus(
            $this->organizationPublicId(),
            $shift->id,
            false
        );

        $this->assertFalse((bool) $updated->is_active);
    }

    public function test_shift_can_be_activated(): void
    {
        $shift = $this->createTestShift(
            $this->organization,
            ['is_active' => false]
        );

        $updated = $this->service->changeStatus(
            $this->organizationPublicId(),
            $shift->id,
            true
        );

        $this->assertTrue((bool) $updated->is_active);
    }

    public function test_shift_index_supports_search_and_pagination(): void
    {
        $this->createTestShift(
            $this->organization,
            [
                'code' => 'MORNING',
                'name_en' => 'Morning Shift',
            ]
        );

        $this->createTestShift(
            $this->organization,
            [
                'code' => 'EVENING',
                'name_en' => 'Evening Shift',
            ]
        );

        $result = $this->service->index(
            $this->organizationPublicId(),
            ['search' => 'MORNING', 'page' => 1]
        );

        $this->assertCount(1, $result['items']);
        $this->assertSame(1, $result['meta']['total']);
    }

    public function test_overnight_shift_can_be_created(): void
    {
        $shift = $this->service->store(
            $this->organizationPublicId(),
            $this->shiftData([
                'code' => 'NIGHT-SHIFT',
                'start_time' => '22:00',
                'end_time' => '06:00',
                'crosses_midnight' => true,
            ])
        );

        $this->assertTrue((bool) $shift->crosses_midnight);
    }

    public function test_invalid_overnight_times_are_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->store(
            $this->organizationPublicId(),
            $this->shiftData([
                'start_time' => '08:00',
                'end_time' => '16:00',
                'crosses_midnight' => true,
            ])
        );
    }

    public function test_break_cannot_equal_shift_duration(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->store(
            $this->organizationPublicId(),
            $this->shiftData([
                'break_minutes' => 480,
            ])
        );
    }

    public function test_shift_from_another_organization_is_not_accessible(): void
    {
        $otherOrganization = $this->createTestOrganization();

        $shift = $this->createTestShift($otherOrganization);

        $this->expectException(NotFoundHttpException::class);

        $this->service->show(
            $this->organizationPublicId(),
            $shift->id
        );
    }
}
