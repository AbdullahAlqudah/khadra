<?php

namespace Tests\Unit;

use App\Modules\Finance\Services\InvoiceAmounts;
use DomainException;
use PHPUnit\Framework\TestCase;

class InvoiceAmountsTest extends TestCase
{
    public function test_exact_minor_unit_calculation(): void
    {
        $this->assertSame(7500, InvoiceAmounts::lineTotal(2500, 3));
    }

    public function test_invoice_total(): void
    {
        $this->assertSame(12500, InvoiceAmounts::add(7500, 5000));
    }

    public function test_credit_note_remaining_amount(): void
    {
        $this->assertSame(9000, InvoiceAmounts::remaining(12000, 3000));
    }

    public function test_full_credit_is_supported(): void
    {
        $this->assertSame(0, InvoiceAmounts::remaining(12000, 12000));
    }

    public function test_credit_cannot_exceed_invoice(): void
    {
        $this->expectException(DomainException::class);

        InvoiceAmounts::remaining(12000, 12001);
    }

    public function test_negative_price_is_rejected(): void
    {
        $this->expectException(DomainException::class);

        InvoiceAmounts::lineTotal(-1, 2);
    }

    public function test_zero_quantity_is_rejected(): void
    {
        $this->expectException(DomainException::class);

        InvoiceAmounts::lineTotal(1000, 0);
    }

    public function test_integer_overflow_is_rejected(): void
    {
        $this->expectException(DomainException::class);

        InvoiceAmounts::lineTotal(PHP_INT_MAX, 2);
    }

    public function test_total_overflow_is_rejected(): void
    {
        $this->expectException(DomainException::class);

        InvoiceAmounts::add(PHP_INT_MAX, 1);
    }
}