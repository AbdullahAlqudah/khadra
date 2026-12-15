<?php

namespace Tests\Feature\Workforce;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\Support\CreatesWorkforceTestData;
use Tests\TestCase;

class DepartmentPositionTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesWorkforceTestData;

    public function test_department_can_be_created(): void
    {
        $organization = $this->createTestOrganization();

        $department = $this->createTestDepartment(
            $organization
        );

        $this->assertNotNull($department->id);

        $this->assertTrue(
            Str::isUlid($department->public_id)
        );

        $this->assertTrue(
            $department->organization->is($organization)
        );

        $this->assertTrue(
            $organization->departments()
                ->get()
                ->contains($department)
        );
    }

    public function test_department_can_have_children(): void
    {
        $organization = $this->createTestOrganization();

        $parent = $this->createTestDepartment(
            $organization
        );

        $child = $this->createTestDepartment(
            $organization,
            ['parent_id' => $parent->id]
        );

        $this->assertTrue(
            $child->parent->is($parent)
        );

        $this->assertTrue(
            $parent->children()->get()->contains($child)
        );
    }

    public function test_active_departments_are_filtered(): void
    {
        $organization = $this->createTestOrganization();

        $active = $this->createTestDepartment(
            $organization
        );

        $this->createTestDepartment(
            $organization,
            ['is_active' => false]
        );

        $departments = $organization
            ->activeDepartments()
            ->get();

        $this->assertCount(1, $departments);

        $this->assertTrue(
            $departments->first()->is($active)
        );
    }

    public function test_root_departments_are_filtered(): void
    {
        $organization = $this->createTestOrganization();

        $root = $this->createTestDepartment(
            $organization
        );

        $this->createTestDepartment(
            $organization,
            ['parent_id' => $root->id]
        );

        $departments = $organization
            ->rootDepartments()
            ->get();

        $this->assertCount(1, $departments);

        $this->assertTrue(
            $departments->first()->is($root)
        );
    }

    public function test_duplicate_department_code_is_rejected(): void
    {
        $organization = $this->createTestOrganization();

        $this->createTestDepartment(
            $organization,
            ['code' => 'HR']
        );

        try {
            $this->createTestDepartment(
                $organization,
                ['code' => 'HR']
            );

            $this->fail('Duplicate department accepted.');
        } catch (QueryException $exception) {
            $this->assertSame(
                1062,
                (int) $exception->errorInfo[1]
            );
        }
    }

    public function test_department_code_can_exist_in_different_organizations(): void
    {
        $first = $this->createTestDepartment(
            $this->createTestOrganization(),
            ['code' => 'HR']
        );

        $second = $this->createTestDepartment(
            $this->createTestOrganization(),
            ['code' => 'HR']
        );

        $this->assertNotSame(
            $first->id,
            $second->id
        );
    }

    public function test_position_relationships_work(): void
    {
        $department = $this->createTestDepartment(
            $this->createTestOrganization()
        );

        $position = $this->createTestPosition(
            $department
        );

        $this->assertTrue(
            $position->department->is($department)
        );

        $this->assertTrue(
            $department->positions()
                ->get()
                ->contains($position)
        );
    }

    public function test_active_positions_are_filtered(): void
    {
        $department = $this->createTestDepartment(
            $this->createTestOrganization()
        );

        $active = $this->createTestPosition(
            $department
        );

        $this->createTestPosition(
            $department,
            ['is_active' => false]
        );

        $positions = $department
            ->activePositions()
            ->get();

        $this->assertCount(1, $positions);

        $this->assertTrue(
            $positions->first()->is($active)
        );
    }

    public function test_managerial_position_is_recognized(): void
    {
        $position = $this->createTestPosition(
            $this->createTestDepartment(
                $this->createTestOrganization()
            ),
            ['is_managerial' => true]
        );

        $this->assertTrue(
            $position->isManagerial()
        );

        $this->assertTrue(
            $position->isActive()
        );
    }

    public function test_duplicate_position_code_is_rejected(): void
    {
        $department = $this->createTestDepartment(
            $this->createTestOrganization()
        );

        $this->createTestPosition(
            $department,
            ['code' => 'MANAGER']
        );

        try {
            $this->createTestPosition(
                $department,
                ['code' => 'MANAGER']
            );

            $this->fail('Duplicate position accepted.');
        } catch (QueryException $exception) {
            $this->assertSame(
                1062,
                (int) $exception->errorInfo[1]
            );
        }
    }
}