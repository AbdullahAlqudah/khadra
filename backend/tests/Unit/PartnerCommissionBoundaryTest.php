<?php

namespace Tests\Unit;

use App\Modules\Finance\Services\PartnerCommissionService;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class PartnerCommissionBoundaryTest extends TestCase
{
    private function policy(array $overrides = []): object
    {
        return (object) array_merge([
            'founding_started_at' => '2026-01-01 00:00:00',
            'founding_expires_at' => '2026-04-01 00:00:00',
            'founding_revoked_at' => null,
            'custom_commission_bps' => 500,
        ], $overrides);
    }

    public function test_before_founding_start_uses_normal_rate(): void
    {
        $service = new PartnerCommissionService();

        $this->assertSame(500, $service->effectiveRate(
            $this->policy(),
            CarbonImmutable::parse('2025-12-31 23:59:59', 'UTC'),
            700
        ));
    }

    public function test_founding_start_is_inclusive(): void
    {
        $service = new PartnerCommissionService();

        $this->assertSame(0, $service->effectiveRate(
            $this->policy(),
            CarbonImmutable::parse('2026-01-01 00:00:00', 'UTC'),
            700
        ));
    }

    public function test_last_second_before_expiry_is_free(): void
    {
        $service = new PartnerCommissionService();

        $this->assertSame(0, $service->effectiveRate(
            $this->policy(),
            CarbonImmutable::parse('2026-03-31 23:59:59', 'UTC'),
            700
        ));
    }

    public function test_exact_expiry_restores_commission(): void
    {
        $service = new PartnerCommissionService();

        $this->assertSame(500, $service->effectiveRate(
            $this->policy(),
            CarbonImmutable::parse('2026-04-01 00:00:00', 'UTC'),
            700
        ));
    }

    public function test_revocation_restores_commission_immediately(): void
    {
        $service = new PartnerCommissionService();

        $this->assertSame(500, $service->effectiveRate(
            $this->policy([
                'founding_revoked_at' => '2026-02-01 00:00:00',
            ]),
            CarbonImmutable::parse('2026-02-01 00:00:00', 'UTC'),
            700
        ));
    }

    public function test_default_rate_is_restored_when_no_custom_rate_exists(): void
    {
        $service = new PartnerCommissionService();

        $this->assertSame(700, $service->effectiveRate(
            $this->policy([
                'custom_commission_bps' => null,
            ]),
            CarbonImmutable::parse('2026-04-02 00:00:00', 'UTC'),
            700
        ));
    }

    public function test_explicit_zero_custom_rate_is_preserved(): void
    {
        $service = new PartnerCommissionService();

        $this->assertSame(0, $service->effectiveRate(
            $this->policy([
                'custom_commission_bps' => 0,
            ]),
            CarbonImmutable::parse('2026-04-02 00:00:00', 'UTC'),
            700
        ));
    }
}