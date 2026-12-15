<?php

namespace Tests\Unit;

use App\Modules\Equipment\Services\RentalRules;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class RentalRulesTest extends TestCase
{
    public function test_same_day_rental(): void
    {
        $this->assertSame(1, RentalRules::days('2027-01-01', '2027-01-01'));
    }

    public function test_inclusive_rental_period(): void
    {
        $this->assertSame(5, RentalRules::days('2027-01-01', '2027-01-05'));
    }

    public function test_exact_rental_amount(): void
    {
        $this->assertSame(125000, RentalRules::total(25000, 5));
    }

    public function test_shared_boundary_is_overlap(): void
    {
        $this->assertTrue(RentalRules::overlaps(
            '2027-01-01', '2027-01-05',
            '2027-01-05', '2027-01-10'
        ));
    }

    public function test_separate_periods_do_not_overlap(): void
    {
        $this->assertFalse(RentalRules::overlaps(
            '2027-01-01', '2027-01-05',
            '2027-01-06', '2027-01-10'
        ));
    }

    public function test_invalid_period_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        RentalRules::days('2027-01-05', '2027-01-01');
    }

    public function test_amount_overflow_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        RentalRules::total(PHP_INT_MAX, 2);
    }

    public function test_free_rental_is_supported(): void
    {
        $this->assertSame(0, RentalRules::total(0, 5));
    }
}