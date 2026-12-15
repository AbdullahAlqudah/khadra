<?php

namespace Tests\Unit;

use App\Modules\Commerce\Services\MarketplaceSettlementCalculator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MarketplaceSettlementCalculatorTest extends TestCase
{
    public function test_normal_settlement(): void
    {
        $result = (new MarketplaceSettlementCalculator())
            ->calculate(100000, 20000, 500);

        $this->assertSame(80000, $result['base_minor']);
        $this->assertSame(4000, $result['commission_minor']);
        $this->assertSame(76000, $result['net_minor']);
    }

    public function test_founding_partner_zero_commission(): void
    {
        $result = (new MarketplaceSettlementCalculator())
            ->calculate(100000, 15000, 0);

        $this->assertSame(0, $result['commission_minor']);
        $this->assertSame(85000, $result['net_minor']);
    }

    public function test_full_refund(): void
    {
        $result = (new MarketplaceSettlementCalculator())
            ->calculate(100000, 100000, 500);

        $this->assertSame(0, $result['commission_minor']);
        $this->assertSame(0, $result['net_minor']);
    }

    public function test_half_up_rounding(): void
    {
        $result = (new MarketplaceSettlementCalculator())
            ->calculate(10, 0, 500);

        $this->assertSame(1, $result['commission_minor']);
        $this->assertSame(9, $result['net_minor']);
    }

    public function test_maximum_commission_rate(): void
    {
        $result = (new MarketplaceSettlementCalculator())
            ->calculate(1000, 100, 10000);

        $this->assertSame(900, $result['commission_minor']);
        $this->assertSame(0, $result['net_minor']);
    }

    public function test_large_amount_does_not_overflow(): void
    {
        $result = (new MarketplaceSettlementCalculator())
            ->calculate(PHP_INT_MAX, 0, 10000);

        $this->assertSame(PHP_INT_MAX, $result['commission_minor']);
        $this->assertSame(0, $result['net_minor']);
    }

    public function test_invalid_gross_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        (new MarketplaceSettlementCalculator())
            ->calculate(0, 0, 500);
    }

    public function test_excessive_refund_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        (new MarketplaceSettlementCalculator())
            ->calculate(1000, 1001, 500);
    }

    public function test_negative_refund_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        (new MarketplaceSettlementCalculator())
            ->calculate(1000, -1, 500);
    }

    public function test_negative_commission_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        (new MarketplaceSettlementCalculator())
            ->calculate(1000, 0, -1);
    }

    public function test_excessive_commission_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        (new MarketplaceSettlementCalculator())
            ->calculate(1000, 0, 10001);
    }

    public function test_settlement_balances(): void
    {
        $calculator = new MarketplaceSettlementCalculator();

        foreach ([1, 10, 999, 10000, 100000] as $gross) {
            foreach ([0, 100, 500, 1250, 10000] as $rate) {
                $refund = intdiv($gross, 3);

                $result = $calculator->calculate(
                    $gross,
                    $refund,
                    $rate
                );

                $this->assertSame(
                    $gross,
                    $result['refund_minor']
                    + $result['commission_minor']
                    + $result['net_minor']
                );
            }
        }
    }
}