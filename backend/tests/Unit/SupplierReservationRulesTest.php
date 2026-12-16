<?php

namespace Tests\Unit;

use App\Modules\Procurement\Services\SupplierReservationRules as Rules;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class SupplierReservationRulesTest extends TestCase
{
    public function test_free_quantity(): void
    {
        $this->assertSame(7000, Rules::freeQuantity(10000, 3000));
    }

    public function test_full_available_quantity_can_be_reserved(): void
    {
        $this->assertTrue(Rules::canReserve(10000, 3000, 7000));
    }

    public function test_over_reservation_is_denied(): void
    {
        $this->assertFalse(Rules::canReserve(10000, 3000, 7001));
    }

    public function test_zero_reservation_is_denied(): void
    {
        $this->assertFalse(Rules::canReserve(10000, 0, 0));
    }

    public function test_negative_reservation_is_denied(): void
    {
        $this->assertFalse(Rules::canReserve(10000, 0, -1));
    }

    public function test_negative_stock_is_invalid(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Rules::freeQuantity(-1, 0);
    }

    public function test_excess_reserved_stock_is_invalid(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Rules::freeQuantity(1000, 1001);
    }

    public function test_reserved_stock_can_be_dispatched(): void
    {
        $this->assertTrue(Rules::canDispatch(10000, 4000, 4000));
    }

    public function test_unreserved_stock_cannot_be_dispatched(): void
    {
        $this->assertFalse(Rules::canDispatch(10000, 4000, 4001));
    }

    public function test_zero_dispatch_is_denied(): void
    {
        $this->assertFalse(Rules::canDispatch(10000, 4000, 0));
    }

    public function test_reserved_stock_can_be_released(): void
    {
        $this->assertTrue(
            Rules::canTransition('reserved', 'released')
        );
    }

    public function test_reserved_stock_can_transition_to_dispatched(): void
    {
        $this->assertTrue(
            Rules::canTransition('reserved', 'dispatched')
        );
    }

    public function test_dispatched_stock_cannot_be_released(): void
    {
        $this->assertFalse(
            Rules::canTransition('dispatched', 'released')
        );
    }

    public function test_released_stock_cannot_be_dispatched(): void
    {
        $this->assertFalse(
            Rules::canTransition('released', 'dispatched')
        );
    }

    public function test_unknown_transition_is_denied(): void
    {
        $this->assertFalse(
            Rules::canTransition('reserved', 'unknown')
        );
    }
}