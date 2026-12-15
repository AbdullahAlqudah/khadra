<?php

namespace Tests\Unit;

use App\Modules\Services\Services\AppointmentLifecycle;
use DomainException;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AppointmentLifecycleTest extends TestCase
{
    public function test_proposed_can_be_confirmed(): void
    {
        $this->assertTrue(
            AppointmentLifecycle::canTransition('proposed', 'confirmed')
        );
    }

    public function test_proposed_can_be_declined(): void
    {
        $this->assertTrue(
            AppointmentLifecycle::canTransition('proposed', 'declined')
        );
    }

    public function test_proposed_can_be_cancelled(): void
    {
        $this->assertTrue(
            AppointmentLifecycle::canTransition('proposed', 'cancelled')
        );
    }

    public function test_confirmed_can_be_completed(): void
    {
        $this->assertTrue(
            AppointmentLifecycle::canTransition('confirmed', 'completed')
        );
    }

    public function test_confirmed_can_be_cancelled(): void
    {
        $this->assertTrue(
            AppointmentLifecycle::canTransition('confirmed', 'cancelled')
        );
    }

    public function test_proposed_cannot_skip_confirmation(): void
    {
        $this->assertFalse(
            AppointmentLifecycle::canTransition('proposed', 'completed')
        );
    }

    public function test_completed_is_terminal(): void
    {
        $this->assertFalse(
            AppointmentLifecycle::canTransition('completed', 'confirmed')
        );
    }

    public function test_cancelled_is_terminal(): void
    {
        $this->assertFalse(
            AppointmentLifecycle::canTransition('cancelled', 'proposed')
        );
    }

    public function test_declined_is_terminal(): void
    {
        $this->assertFalse(
            AppointmentLifecycle::canTransition('declined', 'confirmed')
        );
    }

    public function test_proposed_blocks_availability(): void
    {
        $this->assertTrue(
            AppointmentLifecycle::blocksAvailability('proposed')
        );
    }

    public function test_confirmed_blocks_availability(): void
    {
        $this->assertTrue(
            AppointmentLifecycle::blocksAvailability('confirmed')
        );
    }

    public function test_terminal_states_release_availability(): void
    {
        foreach (['cancelled', 'declined', 'completed'] as $status) {
            $this->assertFalse(
                AppointmentLifecycle::blocksAvailability($status)
            );
        }
    }

    public function test_invalid_transition_throws(): void
    {
        $this->expectException(DomainException::class);

        AppointmentLifecycle::ensureTransition(
            'proposed',
            'completed'
        );
    }

    public function test_unknown_status_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        AppointmentLifecycle::ensureTransition(
            'unknown',
            'confirmed'
        );
    }
}