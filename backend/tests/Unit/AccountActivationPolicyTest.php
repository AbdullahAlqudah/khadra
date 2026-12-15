<?php

namespace Tests\Unit;

use App\Modules\Identity\Services\AccountActivationPolicy;
use PHPUnit\Framework\TestCase;

class AccountActivationPolicyTest extends TestCase
{
    public function test_customer_with_active_profile_can_activate(): void
    {
        $this->assertTrue(
            AccountActivationPolicy::allows(
                ['customer'], true, false
            )
        );
    }

    public function test_customer_without_profile_cannot_activate(): void
    {
        $this->assertFalse(
            AccountActivationPolicy::allows(
                ['customer'], false, false
            )
        );
    }

    public function test_new_business_account_can_activate(): void
    {
        $this->assertTrue(
            AccountActivationPolicy::allows(
                ['partner'], false, true
            )
        );
    }

    public function test_invalid_business_account_cannot_activate(): void
    {
        $this->assertFalse(
            AccountActivationPolicy::allows(
                ['partner'], false, false
            )
        );
    }

    public function test_partner_with_customer_profile_cannot_activate(): void
    {
        $this->assertFalse(
            AccountActivationPolicy::allows(
                ['partner'], true, true
            )
        );
    }

    public function test_privileged_roles_cannot_activate(): void
    {
        foreach (['admin', 'super_admin', 'employee'] as $role) {
            $this->assertFalse(
                AccountActivationPolicy::allows(
                    [$role], false, false
                )
            );

            $this->assertFalse(
                AccountActivationPolicy::allows(
                    ['customer', $role], true, false
                )
            );

            $this->assertFalse(
                AccountActivationPolicy::allows(
                    ['partner', $role], false, true
                )
            );
        }
    }

    public function test_unknown_role_cannot_activate(): void
    {
        $this->assertFalse(
            AccountActivationPolicy::allows(
                ['unknown'], false, true
            )
        );
    }

    public function test_account_without_roles_cannot_activate(): void
    {
        $this->assertFalse(
            AccountActivationPolicy::allows(
                [], false, false
            )
        );
    }

    public function test_mixed_customer_and_partner_roles_are_rejected(): void
    {
        $this->assertFalse(
            AccountActivationPolicy::allows(
                ['customer', 'partner'], true, true
            )
        );
    }

    public function test_expert_role_is_not_a_public_registration_role(): void
    {
        $this->assertFalse(
            AccountActivationPolicy::allows(
                ['agricultural_expert'], false, true
            )
        );
    }
}