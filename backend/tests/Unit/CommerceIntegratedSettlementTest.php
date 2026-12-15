<?php

namespace Tests\Unit;

use App\Modules\Commerce\Services\CommerceIntegrityRules;
use App\Modules\Commerce\Services\MarketplaceSettlementCalculator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CommerceIntegratedSettlementTest extends TestCase
{
    public function test_commission_is_calculated_after_refunds(): void
    {
        $result = (new MarketplaceSettlementCalculator())
            ->calculate(10000, 2000, 1000);

        $this->assertSame(8000, $result['base_minor']);
        $this->assertSame(800, $result['commission_minor']);
        $this->assertSame(7200, $result['net_minor']);
    }

    public function test_zero_commission(): void
    {
        $result = (new MarketplaceSettlementCalculator())
            ->calculate(10000, 2000, 0);

        $this->assertSame(0, $result['commission_minor']);
        $this->assertSame(8000, $result['net_minor']);
    }

    public function test_full_refund_has_no_remaining_proceeds(): void
    {
        $result = (new MarketplaceSettlementCalculator())
            ->calculate(10000, 10000, 1000);

        $this->assertSame(0, $result['net_minor']);
        $this->assertSame(0, $result['commission_minor']);
    }

    public function test_full_commission_is_balanced(): void
    {
        $result = (new MarketplaceSettlementCalculator())
            ->calculate(10000, 2000, 10000);

        $this->assertSame(8000, $result['commission_minor']);
        $this->assertSame(0, $result['net_minor']);
    }

    public function test_calculated_settlements_satisfy_integrity_rules(): void
    {
        $calculator = new MarketplaceSettlementCalculator();
        $rules = new CommerceIntegrityRules();

        foreach ([1, 10, 100, 10000, PHP_INT_MAX] as $gross) {
            foreach ([0, 100, 500, 1000, 10000] as $bps) {
                foreach ([0, intdiv($gross, 2), $gross] as $refund) {
                    $result = $calculator->calculate(
                        $gross,
                        $refund,
                        $bps
                    );

                    $this->assertTrue($rules->settlementBalanced(
                        $result['gross_minor'],
                        $result['commission_minor'],
                        $result['refund_minor'],
                        $result['net_minor']
                    ));
                }
            }
        }
    }

    public function test_excess_refund_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        (new MarketplaceSettlementCalculator())
            ->calculate(1000, 1001, 100);
    }

    public function test_invalid_commission_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        (new MarketplaceSettlementCalculator())
            ->calculate(1000, 0, 10001);
    }
}