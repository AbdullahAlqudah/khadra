<?php

namespace Tests\Unit;

use App\Modules\Services\Services\AppointmentBookingPolicy;
use PHPUnit\Framework\TestCase;

class AppointmentBookingPolicyTest extends TestCase
{
    public function test_accepted_request_can_receive_proposal(): void
    {
        $this->assertTrue(
            (new AppointmentBookingPolicy())->canPropose('accepted')
        );
    }

    public function test_unaccepted_request_cannot_receive_proposal(): void
    {
        $policy = new AppointmentBookingPolicy();

        foreach ([
            'requested', 'quoted', 'scheduled',
            'in_progress', 'completed', 'cancelled',
        ] as $status) {
            $this->assertFalse($policy->canPropose($status));
        }
    }

    public function test_proposed_appointment_can_receive_response(): void
    {
        $this->assertTrue(
            (new AppointmentBookingPolicy())
                ->canRespond('accepted', 'proposed')
        );
    }

    public function test_confirmed_appointment_cannot_be_confirmed_again(): void
    {
        $this->assertFalse(
            (new AppointmentBookingPolicy())
                ->canRespond('scheduled', 'confirmed')
        );
    }

    public function test_completed_request_cannot_receive_response(): void
    {
        $this->assertFalse(
            (new AppointmentBookingPolicy())
                ->canRespond('completed', 'proposed')
        );
    }

    public function test_confirmed_appointment_can_be_cancelled(): void
    {
        $this->assertTrue(
            (new AppointmentBookingPolicy())
                ->canCancel('scheduled', 'confirmed')
        );
    }

    public function test_in_progress_service_cannot_be_cancelled(): void
    {
        $this->assertFalse(
            (new AppointmentBookingPolicy())
                ->canCancel('in_progress', 'confirmed')
        );
    }

    public function test_terminal_appointment_cannot_be_cancelled(): void
    {
        $this->assertFalse(
            (new AppointmentBookingPolicy())
                ->canCancel('accepted', 'declined')
        );
    }

    public function test_customer_can_read_own_appointment(): void
    {
        $this->assertTrue(
            (new AppointmentBookingPolicy())->canRead(1, 1, 2)
        );
    }

    public function test_expert_can_read_assigned_appointment(): void
    {
        $this->assertTrue(
            (new AppointmentBookingPolicy())->canRead(2, 1, 2)
        );
    }

    public function test_unrelated_user_cannot_read_appointment(): void
    {
        $this->assertFalse(
            (new AppointmentBookingPolicy())->canRead(3, 1, 2)
        );
    }

    public function test_administrator_can_read_appointment(): void
    {
        $this->assertTrue(
            (new AppointmentBookingPolicy())->canRead(3, 1, 2, true)
        );
    }

    public function test_only_assigned_expert_can_respond(): void
    {
        $policy = new AppointmentBookingPolicy();

        $this->assertTrue($policy->canExpertRespond(2, 2));
        $this->assertFalse($policy->canExpertRespond(1, 2));
    }

    public function test_confirmed_in_progress_appointment_can_complete(): void
    {
        $this->assertTrue(
            (new AppointmentBookingPolicy())
                ->canComplete('in_progress', 'confirmed')
        );
    }

    public function test_proposed_appointment_cannot_complete(): void
    {
        $this->assertFalse(
            (new AppointmentBookingPolicy())
                ->canComplete('in_progress', 'proposed')
        );
    }
}