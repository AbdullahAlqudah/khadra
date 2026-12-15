<?php

namespace Tests\Unit;

use App\Modules\Finance\Services\FoundingPartnerEligibility;
use PHPUnit\Framework\TestCase;

class FoundingPartnerEligibilityTest extends TestCase
{
    private function partner(
        string $status = 'active',
        string $verification = 'verified'
    ): object {
        return (object) [
            'status' => $status,
            'verification_status' => $verification,
        ];
    }

    public function test_eligible_partner_can_activate_benefit(): void
    {
        $rules = new FoundingPartnerEligibility();

        $this->assertTrue(
            $rules->allows($this->partner(), true, false)
        );
    }

    public function test_inactive_partners_are_rejected(): void
    {
        $rules = new FoundingPartnerEligibility();

        foreach (['pending', 'inactive', 'suspended'] as $status) {
            $this->assertFalse(
                $rules->allows(
                    $this->partner($status),
                    true,
                    false
                )
            );
        }
    }

    public function test_unverified_partners_are_rejected(): void
    {
        $rules = new FoundingPartnerEligibility();

        $this->assertFalse(
            $rules->allows(
                $this->partner('active', 'unverified'),
                true,
                false
            )
        );
    }

    public function test_eligible_activity_is_required(): void
    {
        $rules = new FoundingPartnerEligibility();

        $this->assertFalse(
            $rules->allows($this->partner(), false, false)
        );
    }

    public function test_benefit_cannot_be_activated_twice(): void
    {
        $rules = new FoundingPartnerEligibility();

        $this->assertFalse(
            $rules->allows($this->partner(), true, true)
        );
    }

    public function test_founding_period_is_ninety_days(): void
    {
        $this->assertSame(
            90,
            FoundingPartnerEligibility::BENEFIT_DAYS
        );
    }
}