<?php

namespace Tests\Unit;

use App\Modules\Services\Services\AppointmentEventPolicy;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AppointmentEventPolicyTest extends TestCase
{
    public function test_customer_acceptance_event(): void
    {
        $this->assertSame(
            'customer_accepted',
            (new AppointmentEventPolicy())
                ->responseType('customer', 'confirmed')
        );
    }

    public function test_customer_decline_event(): void
    {
        $this->assertSame(
            'customer_declined',
            (new AppointmentEventPolicy())
                ->responseType('customer', 'declined')
        );
    }

    public function test_expert_acceptance_event(): void
    {
        $this->assertSame(
            'expert_accepted',
            (new AppointmentEventPolicy())
                ->responseType('expert', 'confirmed')
        );
    }

    public function test_expert_decline_event(): void
    {
        $this->assertSame(
            'expert_declined',
            (new AppointmentEventPolicy())
                ->responseType('expert', 'declined')
        );
    }

    public function test_invalid_role_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new AppointmentEventPolicy())
            ->responseType('admin', 'confirmed');
    }

    public function test_invalid_decision_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new AppointmentEventPolicy())
            ->responseType('expert', 'pending');
    }

    public function test_proposal_event(): void
    {
        $this->assertSame(
            'appointment_proposed',
            (new AppointmentEventPolicy())
                ->transitionType(null, 'proposed')
        );
    }

    public function test_confirmation_event(): void
    {
        $this->assertSame(
            'appointment_confirmed',
            (new AppointmentEventPolicy())
                ->transitionType('proposed', 'confirmed')
        );
    }

    public function test_cancellation_event(): void
    {
        $this->assertSame(
            'appointment_cancelled',
            (new AppointmentEventPolicy())
                ->transitionType('confirmed', 'cancelled')
        );
    }

    public function test_completion_event(): void
    {
        $this->assertSame(
            'appointment_completed',
            (new AppointmentEventPolicy())
                ->transitionType('confirmed', 'completed')
        );
    }

    public function test_unchanged_status_has_no_event(): void
    {
        $this->assertNull(
            (new AppointmentEventPolicy())
                ->transitionType('proposed', 'proposed')
        );
    }

    public function test_unknown_status_has_no_event(): void
    {
        $this->assertNull(
            (new AppointmentEventPolicy())
                ->transitionType('proposed', 'unknown')
        );
    }

    public function test_system_event_notifies_both_participants(): void
    {
        $this->assertSame(
            [10, 20],
            (new AppointmentEventPolicy())
                ->recipients(10, 20)
        );
    }

    public function test_customer_action_notifies_expert(): void
    {
        $this->assertSame(
            [20],
            (new AppointmentEventPolicy())
                ->recipients(10, 20, 10)
        );
    }

    public function test_expert_action_notifies_customer(): void
    {
        $this->assertSame(
            [10],
            (new AppointmentEventPolicy())
                ->recipients(10, 20, 20)
        );
    }

    public function test_duplicate_recipients_are_removed(): void
    {
        $this->assertSame(
            [10],
            (new AppointmentEventPolicy())
                ->recipients(10, 10)
        );
    }

    public function test_invalid_recipient_is_excluded(): void
    {
        $this->assertSame(
            [20],
            (new AppointmentEventPolicy())
                ->recipients(0, 20)
        );
    }
}