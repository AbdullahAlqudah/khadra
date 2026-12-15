<?php

namespace Tests\Unit;

use App\Modules\Inventory\Services\InventoryIntegrityRules;
use PHPUnit\Framework\TestCase;

class InventoryIntegrityRulesTest extends TestCase
{
    private function rules(): InventoryIntegrityRules
    {
        return new InventoryIntegrityRules();
    }

    public function test_empty_stock_is_valid(): void
    {
        $this->assertTrue(
            $this->rules()->validBalance(0, 0)
        );
    }

    public function test_reserved_stock_is_valid(): void
    {
        $this->assertTrue(
            $this->rules()->validBalance(1000, 500)
        );
    }

    public function test_negative_reserved_is_invalid(): void
    {
        $this->assertFalse(
            $this->rules()->validBalance(1000, -1)
        );
    }

    public function test_reserved_cannot_exceed_stock(): void
    {
        $this->assertFalse(
            $this->rules()->validBalance(1000, 1001)
        );
    }

    public function test_negative_stock_is_invalid(): void
    {
        $this->assertFalse(
            $this->rules()->validBalance(-1, 0)
        );
    }

    public function test_stock_limit_is_enforced(): void
    {
        $this->assertFalse(
            $this->rules()->validBalance(
                InventoryIntegrityRules::MAX_QUANTITY + 1,
                0
            )
        );
    }

    public function test_available_stock_excludes_reservations(): void
    {
        $this->assertSame(
            600,
            $this->rules()->available(1000, 400)
        );
    }

    public function test_invalid_balance_cannot_return_availability(): void
    {
        $this->expectException(
            \InvalidArgumentException::class
        );

        $this->rules()->available(100, 200);
    }

    public function test_available_stock_can_be_transferred(): void
    {
        $this->assertTrue(
            $this->rules()->canTransfer(1000, 400, 600)
        );
    }

    public function test_reserved_stock_cannot_be_transferred(): void
    {
        $this->assertFalse(
            $this->rules()->canTransfer(1000, 400, 601)
        );
    }

    public function test_zero_transfer_is_invalid(): void
    {
        $this->assertFalse(
            $this->rules()->canTransfer(1000, 0, 0)
        );
    }

    public function test_partial_acceptance_is_valid(): void
    {
        $this->assertTrue(
            $this->rules()->validReceipt(1000, 750, 250)
        );
    }

    public function test_full_rejection_is_valid(): void
    {
        $this->assertTrue(
            $this->rules()->validReceipt(1000, 0, 1000)
        );
    }

    public function test_receipt_must_balance(): void
    {
        $this->assertFalse(
            $this->rules()->validReceipt(1000, 800, 300)
        );
    }

    public function test_negative_receipt_is_invalid(): void
    {
        $this->assertFalse(
            $this->rules()->validReceipt(1000, -1, 1001)
        );
    }

    public function test_zero_receipt_is_invalid(): void
    {
        $this->assertFalse(
            $this->rules()->validReceipt(0, 0, 0)
        );
    }

    public function test_partial_order_receipt_is_valid(): void
    {
        $this->assertTrue(
            $this->rules()->validOrderProgress(1000, 500)
        );
    }

    public function test_over_receipt_is_invalid(): void
    {
        $this->assertFalse(
            $this->rules()->validOrderProgress(1000, 1001)
        );
    }

    public function test_complete_receipt_is_valid(): void
    {
        $this->assertTrue(
            $this->rules()->validOrderProgress(1000, 1000)
        );
    }
}