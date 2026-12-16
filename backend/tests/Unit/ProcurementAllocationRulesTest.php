<?php

namespace Tests\Unit;

use App\Modules\Procurement\Services\ProcurementAllocationRules as Rules;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ProcurementAllocationRulesTest extends TestCase
{
    public function test_zero_accepted_quantity(): void
    {
        $this->assertSame(0, Rules::allocate(10000, 1000, 0));
    }

    public function test_full_quantity(): void
    {
        $this->assertSame(
            10000,
            Rules::allocate(10000, 1000, 1000)
        );
    }

    public function test_half_quantity(): void
    {
        $this->assertSame(
            5000,
            Rules::allocate(10000, 1000, 500)
        );
    }

    public function test_rounding_half_up(): void
    {
        $this->assertSame(51, Rules::allocate(101, 2, 1));
    }

    public function test_rounding_below_half(): void
    {
        $this->assertSame(33, Rules::allocate(100, 3, 1));
    }

    public function test_cumulative_allocation(): void
    {
        $first = Rules::incremental(100, 3, 0, 1);
        $second = Rules::incremental(100, 3, 1, 2);
        $third = Rules::incremental(100, 3, 2, 3);

        $this->assertSame(100, $first + $second + $third);
    }

    public function test_negative_amount_is_denied(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Rules::allocate(-1, 1000, 500);
    }

    public function test_zero_order_quantity_is_denied(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Rules::allocate(100, 0, 0);
    }

    public function test_excess_quantity_is_denied(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Rules::allocate(100, 1000, 1001);
    }

    public function test_negative_quantity_is_denied(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Rules::allocate(100, 1000, -1);
    }

    public function test_decreasing_quantity_is_denied(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Rules::incremental(100, 1000, 500, 400);
    }

    public function test_overflow_is_denied(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Rules::allocate(PHP_INT_MAX, 3, 2);
    }

    public function test_unchanged_quantity_has_no_increment(): void
    {
        $this->assertSame(
            0,
            Rules::incremental(100, 1000, 500, 500)
        );
    }
}