<?php

namespace Tests\Unit;

use App\Modules\Inventory\Services\FefoAllocationPolicy;
use PHPUnit\Framework\TestCase;

final class FefoAllocationPolicyTest extends TestCase
{
    private function batch(
        int $id,
        int $quantity,
        ?string $expiry,
        string $status = 'available'
    ): array {
        return [
            'id' => $id,
            'quantity_milli' => $quantity,
            'expires_at' => $expiry,
            'status' => $status,
        ];
    }

    public function test_earliest_expiry_first(): void
    {
        $result = (new FefoAllocationPolicy())->allocate([
            $this->batch(1, 100, '2026-12-31'),
            $this->batch(2, 100, '2026-12-10'),
        ], 150, '2026-12-06');

        $this->assertSame([
            ['batch_id' => 2, 'quantity_milli' => 100],
            ['batch_id' => 1, 'quantity_milli' => 50],
        ], $result);
    }

    public function test_expired_batches_are_excluded(): void
    {
        $result = (new FefoAllocationPolicy())->allocate([
            $this->batch(1, 100, '2026-12-05'),
            $this->batch(2, 100, '2026-12-10'),
        ], 50, '2026-12-06');

        $this->assertSame(2, $result[0]['batch_id']);
    }

    public function test_non_expiring_batches_are_last(): void
    {
        $result = (new FefoAllocationPolicy())->allocate([
            $this->batch(1, 100, null),
            $this->batch(2, 100, '2026-12-10'),
        ], 50, '2026-12-06');

        $this->assertSame(2, $result[0]['batch_id']);
    }

    public function test_unavailable_batches_are_excluded(): void
    {
        $result = (new FefoAllocationPolicy())->allocate([
            $this->batch(1, 100, '2026-12-07', 'blocked'),
            $this->batch(2, 100, '2026-12-10'),
        ], 50, '2026-12-06');

        $this->assertSame(2, $result[0]['batch_id']);
    }

    public function test_insufficient_quantity_throws(): void
    {
        $this->expectException(\DomainException::class);

        (new FefoAllocationPolicy())->allocate([
            $this->batch(1, 100, null),
        ], 101, '2026-12-06');
    }

    public function test_duplicate_batch_is_rejected(): void
    {
        $this->expectException(
            \InvalidArgumentException::class
        );

        (new FefoAllocationPolicy())->allocate([
            $this->batch(1, 100, null),
            $this->batch(1, 100, null),
        ], 150, '2026-12-06');
    }

    public function test_zero_request_is_rejected(): void
    {
        $this->expectException(
            \InvalidArgumentException::class
        );

        (new FefoAllocationPolicy())->allocate(
            [],
            0,
            '2026-12-06'
        );
    }

    public function test_equal_expiry_uses_stable_id_order(): void
    {
        $result = (new FefoAllocationPolicy())->allocate([
            $this->batch(2, 100, '2026-12-10'),
            $this->batch(1, 100, '2026-12-10'),
        ], 50, '2026-12-06');

        $this->assertSame(1, $result[0]['batch_id']);
    }

    public function test_expiry_today_is_eligible(): void
    {
        $result = (new FefoAllocationPolicy())->allocate([
            $this->batch(1, 100, '2026-12-06'),
        ], 100, '2026-12-06');

        $this->assertSame(
            100,
            $result[0]['quantity_milli']
        );
    }
}