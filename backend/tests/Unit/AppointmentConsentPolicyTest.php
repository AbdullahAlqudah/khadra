<?php

namespace Tests\Unit;

use App\Modules\Services\Services\AppointmentConsentPolicy;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AppointmentConsentPolicyTest extends TestCase
{
    public function test_customer_role(): void
    {
        $this->assertSame(
            'customer',
            (new AppointmentConsentPolicy())
                ->actorRole(1, 1, 2)
        );
    }

    public function test_expert_role(): void
    {
        $this->assertSame(
            'expert',
            (new AppointmentConsentPolicy())
                ->actorRole(2, 1, 2)
        );
    }

    public function test_unrelated_user_has_no_role(): void
    {
        $this->assertNull(
            (new AppointmentConsentPolicy())
                ->actorRole(3, 1, 2)
        );
    }

    public function test_self_booking_has_no_role(): void
    {
        $this->assertNull(
            (new AppointmentConsentPolicy())
                ->actorRole(1, 1, 1)
        );
    }

    public function test_no_responses_remain_proposed(): void
    {
        $this->assertSame(
            'proposed',
            (new AppointmentConsentPolicy())
                ->resultingStatus(null, null)
        );
    }

    public function test_customer_approval_alone_is_insufficient(): void
    {
        $this->assertSame(
            'proposed',
            (new AppointmentConsentPolicy())
                ->resultingStatus('confirmed', null)
        );
    }

    public function test_expert_approval_alone_is_insufficient(): void
    {
        $this->assertSame(
            'proposed',
            (new AppointmentConsentPolicy())
                ->resultingStatus(null, 'confirmed')
        );
    }

    public function test_both_approvals_confirm_appointment(): void
    {
        $this->assertSame(
            'confirmed',
            (new AppointmentConsentPolicy())
                ->resultingStatus(
                    'confirmed',
                    'confirmed'
                )
        );
    }

    public function test_customer_can_decline(): void
    {
        $this->assertSame(
            'declined',
            (new AppointmentConsentPolicy())
                ->resultingStatus(
                    'declined',
                    'confirmed'
                )
        );
    }

    public function test_expert_can_decline(): void
    {
        $this->assertSame(
            'declined',
            (new AppointmentConsentPolicy())
                ->resultingStatus(
                    'confirmed',
                    'declined'
                )
        );
    }

    public function test_invalid_decision_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new AppointmentConsentPolicy())
            ->resultingStatus('approved', null);
    }
}