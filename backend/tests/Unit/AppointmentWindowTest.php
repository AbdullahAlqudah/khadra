<?php

namespace Tests\Unit;

use App\Modules\Services\Services\AppointmentWindow;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AppointmentWindowTest extends TestCase
{
    private function window(string $start, string $end): AppointmentWindow
    {
        return new AppointmentWindow(
            new DateTimeImmutable($start),
            new DateTimeImmutable($end)
        );
    }

    public function test_valid_duration(): void
    {
        $window = $this->window(
            '2027-01-01T09:00:00Z',
            '2027-01-01T10:00:00Z'
        );

        $this->assertSame(3600, $window->durationSeconds());
    }

    public function test_overlapping_appointments(): void
    {
        $first = $this->window(
            '2027-01-01T09:00:00Z',
            '2027-01-01T10:00:00Z'
        );

        $second = $this->window(
            '2027-01-01T09:30:00Z',
            '2027-01-01T10:30:00Z'
        );

        $this->assertTrue($first->overlaps($second));
        $this->assertTrue($second->overlaps($first));
    }

    public function test_adjacent_appointments_do_not_overlap(): void
    {
        $first = $this->window(
            '2027-01-01T09:00:00Z',
            '2027-01-01T10:00:00Z'
        );

        $second = $this->window(
            '2027-01-01T10:00:00Z',
            '2027-01-01T11:00:00Z'
        );

        $this->assertFalse($first->overlaps($second));
    }

    public function test_contained_appointment_overlaps(): void
    {
        $first = $this->window(
            '2027-01-01T09:00:00Z',
            '2027-01-01T11:00:00Z'
        );

        $second = $this->window(
            '2027-01-01T09:30:00Z',
            '2027-01-01T10:00:00Z'
        );

        $this->assertTrue($first->overlaps($second));
    }

    public function test_equal_appointments_overlap(): void
    {
        $window = $this->window(
            '2027-01-01T09:00:00Z',
            '2027-01-01T10:00:00Z'
        );

        $this->assertTrue($window->overlaps($window));
    }

    public function test_reversed_dates_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->window(
            '2027-01-01T10:00:00Z',
            '2027-01-01T09:00:00Z'
        );
    }

    public function test_zero_duration_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->window(
            '2027-01-01T09:00:00Z',
            '2027-01-01T09:00:00Z'
        );
    }

    public function test_short_duration_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->window(
            '2027-01-01T09:00:00Z',
            '2027-01-01T09:10:00Z'
        );
    }

    public function test_excessive_duration_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->window(
            '2027-01-01T09:00:00Z',
            '2027-01-01T18:00:00Z'
        );
    }

    public function test_timezone_normalization(): void
    {
        $window = $this->window(
            '2027-01-01T12:00:00+03:00',
            '2027-01-01T13:00:00+03:00'
        );

        $this->assertSame(
            '2027-01-01T09:00:00+00:00',
            $window->toArray()['starts_at']
        );
    }

    public function test_future_appointment(): void
    {
        $window = $this->window(
            '2027-01-01T09:00:00Z',
            '2027-01-01T10:00:00Z'
        );

        $this->assertTrue(
            $window->isFuture(
                new DateTimeImmutable('2027-01-01T08:00:00Z')
            )
        );
    }

    public function test_start_time_boundary(): void
    {
        $window = $this->window(
            '2027-01-01T09:00:00Z',
            '2027-01-01T10:00:00Z'
        );

        $now = new DateTimeImmutable('2027-01-01T09:00:00Z');

        $this->assertTrue($window->hasStarted($now));
        $this->assertFalse($window->isFuture($now));
    }

    public function test_midnight_crossing(): void
    {
        $window = $this->window(
            '2027-01-01T23:30:00Z',
            '2027-01-02T00:30:00Z'
        );

        $this->assertSame(3600, $window->durationSeconds());
    }
}