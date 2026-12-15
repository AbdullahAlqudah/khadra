<?php

namespace Tests\Feature\Workforce;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\Support\CreatesWorkforceTestData;
use Tests\TestCase;

class EmployeeModelTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesWorkforceTestData;

    public function test_employee_can_be_created(): void
    {
        $employee = $this->createTestEmployee(
            $this->createTestOrganization()
        );

        $this->assertNotNull($employee->id);

        $this->assertTrue(
            Str::isUlid($employee->public_id)
        );

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'status' => 'active',
        ]);
    }

    public function test_employee_belongs_to_membership(): void
    {
        $employee = $this->createTestEmployee(
            $this->createTestOrganization()
        );

        $membership = $employee->organizationMember;

        $this->assertNotNull($membership);

        $this->assertTrue(
            $membership->employee->is($employee)
        );
    }

    public function test_organization_can_have_employees(): void
    {
        $organization = $this->createTestOrganization();

        $first = $this->createTestEmployee(
            $organization
        );

        $second = $this->createTestEmployee(
            $organization
        );

        $employees = $organization->employees()->get();

        $this->assertCount(2, $employees);

        $this->assertTrue($employees->contains($first));

        $this->assertTrue($employees->contains($second));
    }

    public function test_user_can_retrieve_employee_profile(): void
    {
        $employee = $this->createTestEmployee(
            $this->createTestOrganization()
        );

        $user = $employee->organizationMember->user;

        $this->assertTrue(
            $user->employeeProfiles()
                ->get()
                ->contains($employee)
        );
    }

    public function test_active_employee_is_operational(): void
    {
        $employee = $this->createTestEmployee(
            $this->createTestOrganization()
        );

        $this->assertTrue($employee->isActive());

        $this->assertTrue($employee->isOperational());
    }

    public function test_suspended_employee_is_not_operational(): void
    {
        $employee = $this->createTestEmployee(
            $this->createTestOrganization(),
            ['status' => 'suspended']
        );

        $this->assertFalse($employee->isActive());

        $this->assertFalse($employee->isOperational());
    }

    public function test_active_employees_are_filtered(): void
    {
        $organization = $this->createTestOrganization();

        $active = $this->createTestEmployee(
            $organization
        );

        $this->createTestEmployee(
            $organization,
            ['status' => 'suspended']
        );

        $employees = $organization
            ->activeEmployees()
            ->get();

        $this->assertCount(1, $employees);

        $this->assertTrue(
            $employees->first()->is($active)
        );
    }

    public function test_future_employee_is_not_operational(): void
    {
        $employee = $this->createTestEmployee(
            $this->createTestOrganization(),
            ['hire_date' => today()->addMonth()]
        );

        $this->assertFalse(
            $employee->isOperational()
        );
    }

    public function test_duplicate_employee_membership_is_rejected(): void
    {
        $organization = $this->createTestOrganization();

        $employee = $this->createTestEmployee(
            $organization
        );

        try {
            $this->createTestEmployee(
                $organization,
                [
                    'organization_member_id' =>
                        $employee->organization_member_id,
                ]
            );

            $this->fail('Duplicate employee accepted.');
        } catch (QueryException $exception) {
            $this->assertSame(
                1062,
                (int) $exception->errorInfo[1]
            );
        }
    }

    public function test_termination_before_hire_date_is_rejected(): void
    {
        try {
            $this->createTestEmployee(
                $this->createTestOrganization(),
                [
                    'hire_date' => today(),
                    'termination_date' =>
                        today()->subDay(),
                ]
            );

            $this->fail('Invalid termination date accepted.');
        } catch (QueryException $exception) {
            $this->assertContains(
                (int) $exception->errorInfo[1],
                [4025, 3819]
            );

            $this->assertStringContainsString(
                'chk_employee_termination_date',
                $exception->getMessage()
            );
        }
    }

    public function test_probation_before_hire_date_is_rejected(): void
    {
        try {
            $this->createTestEmployee(
                $this->createTestOrganization(),
                [
                    'hire_date' => today(),
                    'probation_end_date' =>
                        today()->subDay(),
                ]
            );

            $this->fail('Invalid probation date accepted.');
        } catch (QueryException $exception) {
            $this->assertContains(
                (int) $exception->errorInfo[1],
                [4025, 3819]
            );

            $this->assertStringContainsString(
                'chk_employee_probation_date',
                $exception->getMessage()
            );
        }
    }

    public function test_termination_reason_is_hidden(): void
    {
        $employee = $this->createTestEmployee(
            $this->createTestOrganization(),
            [
                'termination_reason' =>
                    'Confidential test information',
            ]
        );

        $this->assertArrayNotHasKey(
            'termination_reason',
            $employee->toArray()
        );
    }
}