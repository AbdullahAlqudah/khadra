<?php

namespace Tests\Unit;

use App\Modules\Procurement\Services\ReceiptQualityPolicy;
use PHPUnit\Framework\TestCase;

final class ReceiptQualityPolicyTest extends TestCase
{
    public function test_fully_accepted(): void
    {
        $policy = new ReceiptQualityPolicy();

        $this->assertSame(
            'fully_accepted',
            $policy->classify(1000, 1000, 0)
        );
    }

    public function test_fully_rejected(): void
    {
        $policy = new ReceiptQualityPolicy();

        $this->assertSame(
            'fully_rejected',
            $policy->classify(1000, 0, 1000)
        );
    }

    public function test_partially_accepted(): void
    {
        $policy = new ReceiptQualityPolicy();

        $this->assertSame(
            'partially_accepted',
            $policy->classify(1000, 800, 200)
        );
    }

    public function test_invalid_totals(): void
    {
        $policy = new ReceiptQualityPolicy();

        $this->assertFalse($policy->valid(1000, 800, 300));
        $this->assertFalse($policy->valid(1000, 800, 100));
        $this->assertFalse($policy->valid(1000, 1100, 0));
    }

    public function test_negative_quantities(): void
    {
        $policy = new ReceiptQualityPolicy();

        $this->assertFalse($policy->valid(1000, -1, 1001));
        $this->assertFalse($policy->valid(1000, 1001, -1));
        $this->assertFalse($policy->valid(-1, 0, 0));
    }

    public function test_zero_received_is_invalid(): void
    {
        $policy = new ReceiptQualityPolicy();

        $this->assertSame(
            'invalid',
            $policy->classify(0, 0, 0)
        );
    }

    public function test_empty_rate_is_not_zero(): void
    {
        $policy = new ReceiptQualityPolicy();

        $this->assertNull($policy->percentage(0, 0));
    }

    public function test_valid_percentage(): void
    {
        $policy = new ReceiptQualityPolicy();

        $this->assertSame(75.0, $policy->percentage(3, 4));
        $this->assertSame(33.33, $policy->percentage(1, 3));
        $this->assertSame(100.0, $policy->percentage(5, 5));
    }

    public function test_invalid_percentage(): void
    {
        $policy = new ReceiptQualityPolicy();

        $this->assertNull($policy->percentage(5, 4));
        $this->assertNull($policy->percentage(-1, 4));
    }
}