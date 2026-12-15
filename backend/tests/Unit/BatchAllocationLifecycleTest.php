<?php

namespace Tests\Unit;

use App\Modules\Inventory\Services\BatchAllocationLifecycle;
use PHPUnit\Framework\TestCase;

final class BatchAllocationLifecycleTest extends TestCase
{
    public function test_held_can_be_consumed(): void
    {
        $this->assertTrue(
            (new BatchAllocationLifecycle())
                ->canTransition('held', 'consumed')
        );
    }

    public function test_held_can_be_released(): void
    {
        $this->assertTrue(
            (new BatchAllocationLifecycle())
                ->canTransition('held', 'released')
        );
    }

    public function test_held_can_expire(): void
    {
        $this->assertTrue(
            (new BatchAllocationLifecycle())
                ->canTransition('held', 'expired')
        );
    }

    public function test_consumption_retry_is_allowed(): void
    {
        $this->assertTrue(
            (new BatchAllocationLifecycle())
                ->canTransition('consumed', 'consumed')
        );
    }

    public function test_consumed_cannot_be_released(): void
    {
        $this->assertFalse(
            (new BatchAllocationLifecycle())
                ->canTransition('consumed', 'released')
        );
    }

    public function test_expired_cannot_be_consumed(): void
    {
        $this->assertFalse(
            (new BatchAllocationLifecycle())
                ->canTransition('expired', 'consumed')
        );
    }

    public function test_released_cannot_be_held_again(): void
    {
        $this->assertFalse(
            (new BatchAllocationLifecycle())
                ->canTransition('released', 'held')
        );
    }

    public function test_unknown_status_is_rejected(): void
    {
        $this->assertFalse(
            (new BatchAllocationLifecycle())
                ->canTransition('unknown', 'consumed')
        );
    }

    public function test_available_quantity(): void
    {
        $this->assertSame(
            700,
            (new BatchAllocationLifecycle())
                ->available(1000, 300)
        );
    }

    public function test_overallocation_is_rejected(): void
    {
        $this->expectException(\DomainException::class);

        (new BatchAllocationLifecycle())
            ->available(1000, 1001);
    }

    public function test_negative_quantity_is_rejected(): void
    {
        $this->assertFalse(
            (new BatchAllocationLifecycle())
                ->validQuantity(-1)
        );
    }

    public function test_exact_reservation_allocation(): void
    {
        $this->assertTrue(
            (new BatchAllocationLifecycle())
                ->matchesReservation(
                    1500,
                    [1000, 500]
                )
        );
    }

    public function test_partial_allocation_is_invalid(): void
    {
        $this->assertFalse(
            (new BatchAllocationLifecycle())
                ->matchesReservation(1500, [1000])
        );
    }

    public function test_excess_allocation_is_invalid(): void
    {
        $this->assertFalse(
            (new BatchAllocationLifecycle())
                ->matchesReservation(1500, [1600])
        );
    }

    public function test_empty_allocation_is_invalid(): void
    {
        $this->assertFalse(
            (new BatchAllocationLifecycle())
                ->matchesReservation(1000, [])
        );
    }

    public function test_non_integer_quantity_is_invalid(): void
    {
        $this->assertFalse(
            (new BatchAllocationLifecycle())
                ->matchesReservation(1000, ['1000'])
        );
    }
}