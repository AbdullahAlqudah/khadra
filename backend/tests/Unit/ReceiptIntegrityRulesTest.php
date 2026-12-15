<?php

namespace Tests\Unit;

use App\Modules\Procurement\Services\ReceiptIntegrityRules;
use PHPUnit\Framework\TestCase;

class ReceiptIntegrityRulesTest extends TestCase
{
    private function rules(): ReceiptIntegrityRules
    {
        return new ReceiptIntegrityRules();
    }

    public function test_partial_receipt_is_valid(): void
    {
        $this->assertTrue(
            $this->rules()->validQuantities(
                500, 400, 100, 0, 1000
            )
        );
    }

    public function test_full_rejection_is_valid(): void
    {
        $this->assertTrue(
            $this->rules()->validQuantities(
                500, 0, 500, 0, 1000
            )
        );
    }

    public function test_unbalanced_receipt_is_invalid(): void
    {
        $this->assertFalse(
            $this->rules()->validQuantities(
                500, 400, 200, 0, 1000
            )
        );
    }

    public function test_over_receipt_is_invalid(): void
    {
        $this->assertFalse(
            $this->rules()->validQuantities(
                501, 501, 0, 500, 1000
            )
        );
    }

    public function test_exact_remaining_quantity_is_valid(): void
    {
        $this->assertTrue(
            $this->rules()->validQuantities(
                500, 500, 0, 500, 1000
            )
        );
    }

    public function test_invalid_previous_progress_is_rejected(): void
    {
        $this->assertFalse(
            $this->rules()->validQuantities(
                500, 500, 0, -1, 1000
            )
        );
    }

    public function test_zero_receipt_is_invalid(): void
    {
        $this->assertFalse(
            $this->rules()->validQuantities(
                0, 0, 0, 0, 1000
            )
        );
    }

    public function test_batch_number_requires_tracking(): void
    {
        $this->assertTrue(
            $this->rules()->requiresBatch(
                'B-001', null, null
            )
        );
    }

    public function test_expiration_requires_tracking(): void
    {
        $this->assertTrue(
            $this->rules()->requiresBatch(
                null, null, '2027-12-01'
            )
        );
    }

    public function test_manufacture_date_requires_tracking(): void
    {
        $this->assertTrue(
            $this->rules()->requiresBatch(
                null, '2026-12-01', null
            )
        );
    }

    public function test_untracked_receipt(): void
    {
        $this->assertFalse(
            $this->rules()->requiresBatch(
                null, null, null
            )
        );
    }

    public function test_generated_batch_reference(): void
    {
        $this->assertSame(
            'GR-LINE-10',
            $this->rules()->batchNumber(null, 10)
        );
    }

    public function test_supplier_batch_number_is_preserved(): void
    {
        $this->assertSame(
            'SUP-001',
            $this->rules()->batchNumber(' SUP-001 ', 10)
        );
    }

    public function test_movement_reference_is_lowercase(): void
    {
        $this->assertSame(
            'receipt:10',
            $this->rules()->movementReference(
                'RECEIPT', 10
            )
        );
    }

    public function test_different_lines_have_different_keys(): void
    {
        $this->assertNotSame(
            $this->rules()->movementReference('RECEIPT', 10),
            $this->rules()->movementReference('RECEIPT', 11)
        );
    }
}