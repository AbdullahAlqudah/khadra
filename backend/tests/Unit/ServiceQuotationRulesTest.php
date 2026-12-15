<?php

namespace Tests\Unit;

use App\Modules\Services\Services\ServiceQuotationRules;
use PHPUnit\Framework\TestCase;

class ServiceQuotationRulesTest extends TestCase
{
    public function test_three_decimal_currency(): void
    {
        $rules = new ServiceQuotationRules();

        $this->assertTrue($rules->amountIsValid('25.125', 3));
    }

    public function test_two_decimal_currency(): void
    {
        $rules = new ServiceQuotationRules();

        $this->assertTrue($rules->amountIsValid('25.12', 2));
        $this->assertFalse($rules->amountIsValid('25.125', 2));
    }

    public function test_zero_decimal_currency(): void
    {
        $rules = new ServiceQuotationRules();

        $this->assertTrue($rules->amountIsValid('25', 0));
        $this->assertFalse($rules->amountIsValid('25.5', 0));
    }

    public function test_zero_amount_is_rejected(): void
    {
        $rules = new ServiceQuotationRules();

        $this->assertFalse($rules->amountIsValid('0.000', 3));
    }

    public function test_negative_amount_is_rejected(): void
    {
        $rules = new ServiceQuotationRules();

        $this->assertFalse($rules->amountIsValid('-25', 3));
    }

    public function test_exponential_notation_is_rejected(): void
    {
        $rules = new ServiceQuotationRules();

        $this->assertFalse($rules->amountIsValid('1e5', 3));
    }

    public function test_invalid_currency_precision_is_rejected(): void
    {
        $rules = new ServiceQuotationRules();

        $this->assertFalse($rules->amountIsValid('25', 4));
        $this->assertFalse($rules->amountIsValid('25', -1));
    }

    public function test_trailing_zeroes_do_not_change_precision(): void
    {
        $rules = new ServiceQuotationRules();

        $this->assertTrue($rules->amountIsValid('25.120', 2));
    }

    public function test_invalid_amounts_are_rejected(): void
    {
        $rules = new ServiceQuotationRules();

        foreach (['NaN', 'Infinity', '', 'abc', '1,000'] as $amount) {
            $this->assertFalse(
                $rules->amountIsValid($amount, 3)
            );
        }
    }

    public function test_amount_length_is_bounded(): void
    {
        $rules = new ServiceQuotationRules();

        $this->assertFalse(
            $rules->amountIsValid('9999999999999', 3)
        );
    }
}