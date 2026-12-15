<?php

namespace Tests\Unit;

use App\Modules\Partners\Services\SupplierWorkspacePolicy;
use PHPUnit\Framework\TestCase;

class SupplierWorkspaceBoundaryTest extends TestCase
{
    private function workspace(): array
    {
        return [
            'type' => 'partner',
            'operational' => true,
            'owner_type' => 'organization',
            'membership_role' => 'owner',
            'activities' => [[
                'code' => 'supplier',
                'public_id' => 'supplier-activity',
                'operational' => true,
            ]],
        ];
    }

    public function test_missing_membership_is_denied(): void
    {
        $workspace = $this->workspace();

        unset($workspace['membership_role']);

        $this->assertFalse(
            SupplierWorkspacePolicy::allows($workspace)
        );
    }

    public function test_unknown_owner_type_is_denied(): void
    {
        $this->assertFalse(
            SupplierWorkspacePolicy::allows([
                ...$this->workspace(),
                'owner_type' => 'unknown',
            ])
        );
    }

    public function test_empty_activity_identifier_is_denied(): void
    {
        $workspace = $this->workspace();
        $workspace['activities'][0]['public_id'] = '';

        $this->assertFalse(
            SupplierWorkspacePolicy::allows($workspace)
        );
    }

    public function test_manager_is_allowed(): void
    {
        $this->assertTrue(
            SupplierWorkspacePolicy::allows([
                ...$this->workspace(),
                'membership_role' => 'manager',
            ])
        );
    }

    public function test_string_operational_flag_is_denied(): void
    {
        $this->assertFalse(
            SupplierWorkspacePolicy::allows([
                ...$this->workspace(),
                'operational' => 'true',
            ])
        );
    }

    public function test_missing_activities_are_denied(): void
    {
        $this->assertFalse(
            SupplierWorkspacePolicy::allows([
                ...$this->workspace(),
                'activities' => [],
            ])
        );
    }
}