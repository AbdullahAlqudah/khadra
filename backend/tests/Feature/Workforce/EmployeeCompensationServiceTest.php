<?php

namespace Tests\Feature\Workforce;

use App\Modules\Workforce\Services\AdminEmployeeCompensationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesWorkforceTestData;
use Tests\TestCase;

class EmployeeCompensationServiceTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesWorkforceTestData;

    private function service(): AdminEmployeeCompensationService
    {
        return app(AdminEmployeeCompensationService::class);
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
            'notes' => 'Test compensation',
        ], $attributes);
    }

    public function test_compensation_can_be_created_as_pending(): void
    {
        $context = $this->createContext();

        $result = $this->service()->store(
            $context['organization']->public_id,
            $context['employee']->public_id,
            $this->compensationData()
        );

        $this->assertNotNull($result->id);

        $this->assertSame(
            $context['employee']->id,
            (int) $result->employee_id
        );

        $this->assertNull($result->approved_by_user_id);

        $this->assertDatabaseHas('employee_compensations', [
            'id' => $result->id,
            'employee_id' => $context['employee']->id,
            'compensation_type' => 'salary',
            'payment_frequency' => 'monthly',
            'approved_by_user_id' => null,
        ]);
    }

    public function test_inactive_currency_is_rejected(): void
    {
        $context = $this->createContext();

        $currencyId = DB::table('currencies')->insertGetId([
            'code' => 'TST',
            'name_ar' => 'عملة تجريبية',
            'name_en' => 'Test Currency',
            'symbol' => 'TST',
            'decimal_places' => 2,
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $this->service()->store(
                $context['organization']->public_id,
                $context['employee']->public_id,
                $this->compensationData([
                    'currency_id' => $currencyId,
                ])
            );

            $this->fail('Inactive currency was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'currency_id',
                $exception->errors()
            );
        }

        $this->assertDatabaseMissing('employee_compensations', [
            'employee_id' => $context['employee']->id,
            'currency_id' => $currencyId,
        ]);
    }

    public function test_overlapping_compensation_period_is_rejected(): void
    {
        $context = $this->createContext();

        $this->createTestCompensation(
            $context['employee'],
            [
                'effective_from' => today()->subWeek(),
                'effective_until' => null,
            ]
        );

        try {
            $this->service()->store(
                $context['organization']->public_id,
                $context['employee']->public_id,
                $this->compensationData([
                    'effective_from' => today()->toDateString(),
                ])
            );

            $this->fail('Overlapping compensation was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'effective_from',
                $exception->errors()
            );
        }
    }

    public function test_pending_compensation_can_be_updated(): void
    {
        $context = $this->createContext();

        $compensation = $this->createTestCompensation(
            $context['employee']
        );

        $result = $this->service()->update(
            $context['organization']->public_id,
            $context['employee']->public_id,
            $compensation->id,
            $this->compensationData([
                'base_amount' => '650.000',
                'notes' => 'Updated compensation',
            ])
        );

        $this->assertSame(
            '650.000',
            $result->base_amount
        );

        $this->assertNull($result->approved_by_user_id);

        $this->assertDatabaseHas('employee_compensations', [
            'id' => $compensation->id,
            'base_amount' => '650.000',
            'approved_by_user_id' => null,
        ]);
    }

    public function test_approved_compensation_cannot_be_updated(): void
    {
        $context = $this->createContext();

        $approver = $this->createTestUser();

        $compensation = $this->createTestCompensation(
            $context['employee'],
            [
                'approved_by_user_id' => $approver->id,
            ]
        );

        try {
            $this->service()->update(
                $context['organization']->public_id,
                $context['employee']->public_id,
                $compensation->id,
                $this->compensationData([
                    'base_amount' => '900.000',
                ])
            );

            $this->fail('Approved compensation was modified.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'compensation',
                $exception->errors()
            );
        }

        $this->assertDatabaseHas('employee_compensations', [
            'id' => $compensation->id,
            'base_amount' => '500.000',
            'approved_by_user_id' => $approver->id,
        ]);
    }

    public function test_pending_compensation_can_be_approved(): void
    {
        $context = $this->createContext();

        $approver = $this->createTestUser();

        $compensation = $this->createTestCompensation(
            $context['employee']
        );

        $result = $this->service()->approve(
            $context['organization']->public_id,
            $context['employee']->public_id,
            $compensation->id,
            $approver->id
        );

        $this->assertSame(
            $approver->id,
            (int) $result->approved_by_user_id
        );

        $this->assertDatabaseHas('employee_compensations', [
            'id' => $compensation->id,
            'approved_by_user_id' => $approver->id,
        ]);
    }

    public function test_already_approved_compensation_cannot_be_approved_again(): void
    {
        $context = $this->createContext();

        $firstApprover = $this->createTestUser();

        $secondApprover = $this->createTestUser();

        $compensation = $this->createTestCompensation(
            $context['employee'],
            [
                'approved_by_user_id' => $firstApprover->id,
            ]
        );

        try {
            $this->service()->approve(
                $context['organization']->public_id,
                $context['employee']->public_id,
                $compensation->id,
                $secondApprover->id
            );

            $this->fail('Compensation was approved twice.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'compensation',
                $exception->errors()
            );
        }

        $this->assertDatabaseHas('employee_compensations', [
            'id' => $compensation->id,
            'approved_by_user_id' => $firstApprover->id,
        ]);
    }

    public function test_compensation_index_can_filter_pending_records(): void
    {
        $context = $this->createContext();

        $pending = $this->createTestCompensation(
            $context['employee']
        );

        $approver = $this->createTestUser();

        $this->createTestCompensation(
            $context['employee'],
            [
                'approved_by_user_id' => $approver->id,
            ]
        );

        $result = $this->service()->index(
            $context['organization']->public_id,
            $context['employee']->public_id,
            [
                'approval_status' => 'pending',
            ]
        );

        $this->assertSame(1, $result['meta']['total']);

        $this->assertSame(
            $pending->id,
            $result['items'][0]->id
        );
    }
}
