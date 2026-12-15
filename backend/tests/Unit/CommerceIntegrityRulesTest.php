<?php

namespace Tests\Unit;

use App\Modules\Commerce\Services\CommerceIntegrityRules;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CommerceIntegrityRulesTest extends TestCase
{
    private function rules(): CommerceIntegrityRules
    {
        return new CommerceIntegrityRules();
    }

    public function test_full_refund_is_allowed(): void
    {
        $this->assertTrue(
            $this->rules()->refundAllowed(1000, 0, 1000)
        );
    }

    public function test_partial_refund_is_allowed(): void
    {
        $this->assertTrue(
            $this->rules()->refundAllowed(1000, 200, 300)
        );
    }

    public function test_excess_refund_is_rejected(): void
    {
        $this->assertFalse(
            $this->rules()->refundAllowed(1000, 800, 201)
        );
    }

    public function test_duplicate_full_refund_is_rejected(): void
    {
        $this->assertFalse(
            $this->rules()->refundAllowed(1000, 1000, 1000)
        );
    }

    public function test_negative_refund_is_rejected(): void
    {
        $this->assertFalse(
            $this->rules()->refundAllowed(1000, 0, -1)
        );
    }

    public function test_zero_refund_is_rejected(): void
    {
        $this->assertFalse(
            $this->rules()->refundAllowed(1000, 0, 0)
        );
    }

    public function test_invalid_capture_is_rejected(): void
    {
        $this->assertFalse(
            $this->rules()->refundAllowed(-1000, 0, 1)
        );
    }

    public function test_invalid_refund_history_is_rejected(): void
    {
        $this->assertFalse(
            $this->rules()->refundAllowed(1000, 1100, 1)
        );
    }

    public function test_balanced_settlement(): void
    {
        $this->assertTrue(
            $this->rules()->settlementBalanced(
                10000, 1000, 2000, 7000
            )
        );
    }

    public function test_incorrect_settlement_is_rejected(): void
    {
        $this->assertFalse(
            $this->rules()->settlementBalanced(
                10000, 1000, 2000, 8000
            )
        );
    }

    public function test_negative_settlement_is_rejected(): void
    {
        $this->assertFalse(
            $this->rules()->settlementBalanced(
                1000, 100, 1000, -100
            )
        );
    }

    public function test_commission_cannot_exceed_gross(): void
    {
        $this->assertFalse(
            $this->rules()->settlementBalanced(
                1000, 1100, 0, 0
            )
        );
    }

    public function test_zero_fee_settlement_is_balanced(): void
    {
        $this->assertTrue(
            $this->rules()->settlementBalanced(
                1000, 0, 0, 1000
            )
        );
    }

    public function test_balanced_journal(): void
    {
        $this->assertTrue(
            $this->rules()->journalBalanced(
                [1000, 2000],
                [3000]
            )
        );
    }

    public function test_unbalanced_journal(): void
    {
        $this->assertFalse(
            $this->rules()->journalBalanced(
                [1000],
                [999]
            )
        );
    }

    public function test_empty_journal_is_invalid(): void
    {
        $this->assertFalse(
            $this->rules()->journalBalanced([], [])
        );
    }

    public function test_zero_journal_is_invalid(): void
    {
        $this->assertFalse(
            $this->rules()->journalBalanced([0], [0])
        );
    }

    public function test_integer_amounts_are_summed(): void
    {
        $this->assertSame(
            600,
            $this->rules()->sum([100, 200, 300])
        );
    }

    public function test_negative_amount_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->rules()->sum([100, -1]);
    }

    public function test_decimal_amount_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->rules()->sum([1.5]);
    }

    public function test_numeric_string_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->rules()->sum(['100']);
    }

    public function test_integer_overflow_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->rules()->sum([PHP_INT_MAX, 1]);
    }
}