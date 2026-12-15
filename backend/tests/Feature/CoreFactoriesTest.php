<?php

namespace Tests\Feature;

use Database\Factories\OrganizationFactory;
use Database\Factories\OrganizationMemberFactory;
use Database\Factories\CustomerFactory;
use Database\Factories\PartnerFactory;
use Database\Factories\PartnerActivityFactory;
use Database\Factories\DepartmentFactory;
use Database\Factories\PositionFactory;
use Database\Factories\EmployeeFactory;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CoreFactoriesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReferenceDataSeeder::class);
    }

    public function test_organization_factory(): void
    {
        $organization = OrganizationFactory::new()->create();

        $this->assertModelExists($organization);
    }

    public function test_membership_factory(): void
    {
        $member = OrganizationMemberFactory::new()->create();

        $this->assertModelExists($member);
        $this->assertNotNull($member->organization);
        $this->assertNotNull($member->user);
    }

    public function test_customer_factory(): void
    {
        $individual = CustomerFactory::new()->create();

        $organization = CustomerFactory::new()
            ->organization()
            ->create();

        $this->assertNotNull($individual->user_id);
        $this->assertNull($individual->organization_id);

        $this->assertNull($organization->user_id);
        $this->assertNotNull($organization->organization_id);
    }

    public function test_partner_factory(): void
    {
        $individual = PartnerFactory::new()->create();

        $organization = PartnerFactory::new()
            ->organization()
            ->verified()
            ->create();

        $this->assertModelExists($individual);
        $this->assertModelExists($organization);

        $this->assertNull($organization->user_id);
        $this->assertNotNull($organization->organization_id);
    }

    public function test_partner_activity_factory(): void
    {
        $activity = PartnerActivityFactory::new()->create();

        $this->assertModelExists($activity);
        $this->assertNotNull($activity->partner);
        $this->assertNotNull($activity->activity);
    }

    public function test_department_factory(): void
    {
        $department = DepartmentFactory::new()->create();

        $this->assertModelExists($department);
        $this->assertNotNull($department->organization);
    }

    public function test_position_factory(): void
    {
        $position = PositionFactory::new()
            ->managerial()
            ->create();

        $this->assertModelExists($position);
        $this->assertNotNull($position->department);
        $this->assertTrue($position->is_managerial);
    }

    public function test_employee_factory(): void
    {
        $employee = EmployeeFactory::new()->create();

        $this->assertModelExists($employee);
        $this->assertNotNull($employee->organizationMember);
    }
}