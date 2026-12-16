<?php

namespace Tests\Unit;

use App\Modules\Procurement\Services\ProcurementFinancialRules as Rules;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ProcurementFinancialRulesTest extends TestCase
{
    public function test_outstanding_balance(): void
    {
        $this->assertSame(
            7000,
            Rules::outstanding(10000, 3000)
        );
    }

    public function test_zero_accepted_value_is_not_due(): void
    {
        $this->assertSame('not_due', Rules::status(0, 0));
    }

    public function test_unpaid_status(): void
    {
        $this->assertSame('unpaid', Rules::status(10000, 0));
    }

    public function test_partial_payment_status(): void
    {
        $this->assertSame(
            'partially_paid',
            Rules::status(10000, 3000)
        );
    }

    public function test_full_payment_status(): void
    {
        $this->assertSame(
            'paid',
            Rules::status(10000, 10000)
        );
    }

    public function test_overpayment_is_invalid(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Rules::outstanding(10000, 10001);
    }

    public function test_negative_payment_is_invalid(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Rules::outstanding(10000, -1);
    }

    public function test_negative_accepted_value_is_invalid(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Rules::outstanding(-1, 0);
    }

    public function test_valid_payment_submission(): void
    {
        $this->assertTrue(
            Rules::canSubmit(10000, 3000, 2000, 5000)
        );
    }

    public function test_pending_payment_reduces_capacity(): void
    {
        $this->assertFalse(
            Rules::canSubmit(10000, 3000, 2000, 5001)
        );
    }

    public function test_zero_payment_is_denied(): void
    {
        $this->assertFalse(
            Rules::canSubmit(10000, 0, 0, 0)
        );
    }

    public function test_negative_payment_is_denied(): void
    {
        $this->assertFalse(
            Rules::canSubmit(10000, 0, 0, -1)
        );
    }

    public function test_paid_payable_cannot_receive_new_payment(): void
    {
        $this->assertFalse(
            Rules::canSubmit(10000, 10000, 0, 1)
        );
    }

    public function test_negative_pending_amount_is_denied(): void
    {
        $this->assertFalse(
            Rules::canSubmit(10000, 0, -1, 100)
        );
    }

    public function test_direct_payment_is_supported(): void
    {
        $this->assertTrue(Rules::validChannel('direct'));
    }

    public function test_platform_payment_is_supported(): void
    {
        $this->assertTrue(Rules::validChannel('platform'));
    }

    public function test_unknown_channel_is_denied(): void
    {
        $this->assertFalse(Rules::validChannel('unknown'));
    }

    public function test_self_review_is_denied(): void
    {
        $this->assertFalse(
            Rules::canReview('pending_review', 5, 5)
        );
    }

    public function test_independent_review_is_allowed(): void
    {
        $this->assertTrue(
            Rules::canReview('pending_review', 5, 6)
        );
    }

    public function test_confirmed_payment_cannot_be_reviewed_again(): void
    {
        $this->assertFalse(
            Rules::canReview('confirmed', 5, 6)
        );
    }
}