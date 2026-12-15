<?php

namespace Tests\Unit;

use App\Modules\Partners\Services\SupplierWorkspacePolicy;
use PHPUnit\Framework\TestCase;

class SupplierWorkspacePolicyTest extends TestCase
{
    private function workspace(): array
    {
        return [
            'type' => 'partner',
            'operational' => true,
            'owner_type' => 'individual',
            'activities' => [[
                'public_id' => 'activity',
                'code' => 'supplier',
                'operational' => true,
            ]],
        ];
    }

    public function test_individual_supplier_can_manage(): void
    {
        $this->assertTrue(
            SupplierWorkspacePolicy::allows($this->workspace())
        );
    }

    public function test_inactive_workspace_is_denied(): void
    {
        $this->assertFalse(SupplierWorkspacePolicy::allows([
            ...$this->workspace(),
            'operational' => false,
        ]));
    }

    public function test_customer_is_denied(): void
    {
        $this->assertFalse(SupplierWorkspacePolicy::allows([
            ...$this->workspace(),
            'type' => 'customer',
        ]));
    }

    public function test_organization_owner_is_allowed(): void
    {
        $this->assertTrue(SupplierWorkspacePolicy::allows([
            ...$this->workspace(),
            'owner_type' => 'organization',
            'membership_role' => 'owner',
        ]));
    }

    public function test_organization_member_is_denied(): void
    {
        $this->assertFalse(SupplierWorkspacePolicy::allows([
            ...$this->workspace(),
            'owner_type' => 'organization',
            'membership_role' => 'member',
        ]));
    }

    public function test_unapproved_activity_is_denied(): void
    {
        $this->assertFalse(SupplierWorkspacePolicy::allows([
            ...$this->workspace(),
            'activities' => [[
                'public_id' => 'activity',
                'code' => 'supplier',
                'operational' => false,
            ]],
        ]));
    }

    public function test_marketplace_activity_is_not_supplier(): void
    {
        $this->assertFalse(SupplierWorkspacePolicy::allows([
            ...$this->workspace(),
            'activities' => [[
                'public_id' => 'activity',
                'code' => 'marketplace_seller',
                'operational' => true,
            ]],
        ]));
    }
}