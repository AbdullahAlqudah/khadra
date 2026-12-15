<?php

namespace Tests\Unit;

use App\Modules\Finance\Services\PartnerCommissionService;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class PartnerCommissionServiceTest extends TestCase
{
    private function policy(array $changes = []): object
    {
        return (object) array_merge([
            'custom_commission_bps' => null,
            'founding_started_at' => '2026-01-01 00:00:00',
            'founding_expires_at' => '2026-04-01 00:00:00',
            'founding_revoked_at' => null,
        ], $changes);
    }

    public function test_active_founding_partner_pays_no_commission(): void
    {
        $service = new PartnerCommissionService();

        $this->assertSame(0, $service->effectiveRate(
            $this->policy(),
            CarbonImmutable::parse('2026-02-01', 'UTC'),
            500
        ));
    }

    public function test_expired_benefit_uses_default_rate(): void
    {
        $service = new PartnerCommissionService();

        $this->assertSame(500, $service->effectiveRate(
            $this->policy(),
            CarbonImmutable::parse('2026-04-01', 'UTC'),
            500
        ));
    }

    public function test_expired_benefit_uses_custom_rate(): void
    {
        $service = new PartnerCommissionService();

        $this->assertSame(300, $service->effectiveRate(
            $this->policy(['custom_commission_bps' => 300]),
            CarbonImmutable::parse('2026-05-01', 'UTC'),
            500
        ));
    }

    public function test_revoked_benefit_uses_normal_rate(): void
    {
        $service = new PartnerCommissionService();

        $this->assertSame(500, $service->effectiveRate(
            $this->policy([
                'founding_revoked_at' => '2026-02-01 00:00:00',
            ]),
            CarbonImmutable::parse('2026-02-02', 'UTC'),
            500
        ));
    }

    public function test_benefit_does_not_apply_before_activation(): void
    {
        $service = new PartnerCommissionService();

        $this->assertSame(500, $service->effectiveRate(
            $this->policy(),
            CarbonImmutable::parse('2025-12-31', 'UTC'),
            500
        ));
    }

    public function test_founding_benefit_overrides_custom_rate(): void
    {
        $service = new PartnerCommissionService();

        $this->assertSame(0, $service->effectiveRate(
            $this->policy(['custom_commission_bps' => 250]),
            CarbonImmutable::parse('2026-02-01', 'UTC'),
            500
        ));
    }
}