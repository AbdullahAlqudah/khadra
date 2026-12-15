<?php

namespace Tests\Unit;

use App\Modules\Services\Services\AppointmentExpirationPolicy;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class AppointmentExpirationPolicyTest extends TestCase
{
    private function time(string $value): DateTimeImmutable
    {
        return new DateTimeImmutable($value);
    }

    public function test_future_proposal_is_not_expired(): void
    {
        $policy = new AppointmentExpirationPolicy();

        $this->assertFalse($policy->hasExpired(
            'proposed',
            $this->time('2027-01-01T12:00:00Z'),
            $this->time('2027-01-01T11:00:00Z')
        ));
    }

    public function test_proposal_expires_at_start_boundary(): void
    {
        $policy = new AppointmentExpirationPolicy();

        $this->assertTrue($policy->hasExpired(
            'proposed',
            $this->time('2027-01-01T12:00:00Z'),
            $this->time('2027-01-01T12:00:00Z')
        ));
    }

    public function test_past_proposal_is_expired(): void
    {
        $policy = new AppointmentExpirationPolicy();

        $this->assertTrue($policy->hasExpired(
            'proposed',
            $this->time('2027-01-01T12:00:00Z'),
            $this->time('2027-01-01T13:00:00Z')
        ));
    }

    public function test_confirmed_appointment_does_not_expire(): void
    {
        $policy = new AppointmentExpirationPolicy();

        $this->assertFalse($policy->hasExpired(
            'confirmed',
            $this->time('2027-01-01T12:00:00Z'),
            $this->time('2027-01-01T13:00:00Z')
        ));
    }

    public function test_expired_proposal_releases_availability(): void
    {
        $policy = new AppointmentExpirationPolicy();

        $this->assertFalse($policy->blocksAvailability(
            'proposed',
            $this->time('2027-01-01T12:00:00Z'),
            $this->time('2027-01-01T13:00:00Z')
        ));
    }

    public function test_future_proposal_blocks_availability(): void
    {
        $policy = new AppointmentExpirationPolicy();

        $this->assertTrue($policy->blocksAvailability(
            'proposed',
            $this->time('2027-01-01T12:00:00Z'),
            $this->time('2027-01-01T11:00:00Z')
        ));
    }

    public function test_confirmed_appointment_blocks_availability(): void
    {
        $policy = new AppointmentExpirationPolicy();

        $this->assertTrue($policy->blocksAvailability(
            'confirmed',
            $this->time('2027-01-01T12:00:00Z'),
            $this->time('2027-01-01T13:00:00Z')
        ));
    }

    public function test_terminal_states_do_not_block_availability(): void
    {
        $policy = new AppointmentExpirationPolicy();

        foreach ([
            'cancelled',
            'completed',
            'declined',
        ] as $status) {
            $this->assertFalse($policy->blocksAvailability(
                $status,
                $this->time('2027-01-01T12:00:00Z'),
                $this->time('2027-01-01T11:00:00Z')
            ));
        }
    }

    public function test_expiration_respects_timezone_offsets(): void
    {
        $policy = new AppointmentExpirationPolicy();

        $this->assertTrue($policy->hasExpired(
            'proposed',
            $this->time('2027-01-01T15:00:00+03:00'),
            $this->time('2027-01-01T12:00:00Z')
        ));
    }
}