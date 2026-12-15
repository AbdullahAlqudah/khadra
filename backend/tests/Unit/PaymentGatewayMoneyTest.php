<?php

namespace Tests\Unit;

use App\Modules\Finance\Payments\Data\PaymentMoney;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PaymentGatewayMoneyTest extends TestCase
{
    public function test_jordanian_dinar_precision(): void
    {
        $money = PaymentMoney::fromDecimal(
            '20.125', 'JOD', 3
        );

        $this->assertSame('20125', $money->minor);
        $this->assertSame('20.125', $money->decimal());
    }

    public function test_usd_precision(): void
    {
        $money = PaymentMoney::fromDecimal(
            '20.1', 'USD', 2
        );

        $this->assertSame('2010', $money->minor);
        $this->assertSame('20.10', $money->decimal());
    }

    public function test_zero_decimal_currency(): void
    {
        $money = PaymentMoney::fromDecimal(
            '500', 'JPY', 0
        );

        $this->assertSame('500', $money->minor);
        $this->assertSame('500', $money->decimal());
    }

    public function test_small_amount(): void
    {
        $money = PaymentMoney::fromDecimal(
            '0.001', 'JOD', 3
        );

        $this->assertSame('1', $money->minor);
        $this->assertSame('0.001', $money->decimal());
    }

    public function test_currency_mismatch(): void
    {
        $this->assertFalse(
            (new PaymentMoney('1000', 'JOD', 3))
                ->equals(
                    new PaymentMoney('1000', 'USD', 3)
                )
        );
    }

    public function test_precision_mismatch(): void
    {
        $this->assertFalse(
            (new PaymentMoney('1000', 'JOD', 3))
                ->equals(
                    new PaymentMoney('1000', 'JOD', 2)
                )
        );
    }

    public function test_negative_amount_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        PaymentMoney::fromDecimal('-20', 'JOD', 3);
    }

    public function test_zero_amount_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        PaymentMoney::fromDecimal('0', 'JOD', 3);
    }

    public function test_excess_precision_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        PaymentMoney::fromDecimal('1.0001', 'JOD', 3);
    }

    public function test_scientific_notation_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        PaymentMoney::fromDecimal('1e3', 'JOD', 3);
    }
}