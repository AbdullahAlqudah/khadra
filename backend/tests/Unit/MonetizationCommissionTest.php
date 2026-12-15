<?php

namespace Tests\Unit;

use App\Modules\Finance\Services\CommissionRatePolicy;
use App\Modules\Finance\Services\PartnerCommissionService;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MonetizationCommissionTest extends TestCase
{
    #[DataProvider('amounts')]
    public function test_calculation(
        int $amount,
        int $rate,
        int $expected
    ): void {
        $this->assertSame(
            $expected,
            (new CommissionRatePolicy())->calculate($amount, $rate)
        );
    }

    public static function amounts(): array
    {
        return [
            [10000, 0, 0],
            [10000, 500, 500],
            [10000, 750, 750],
            [10000, 10000, 10000],
            [1, 4999, 0],
            [1, 5000, 1],
            [PHP_INT_MAX, 10000, PHP_INT_MAX],
        ];
    }

    #[DataProvider('boundaries')]
    public function test_founding_boundary(
        string $at,
        ?string $revoked,
        int $expected
    ): void {
        $policy = (object) [
            'founding_started_at' => '2026-01-01 00:00:00',
            'founding_expires_at' => '2026-04-01 00:00:00',
            'founding_revoked_at' => $revoked,
            'custom_commission_bps' => 750,
        ];

        $this->assertSame(
            $expected,
            (new PartnerCommissionService())->effectiveRate(
                $policy,
                CarbonImmutable::parse($at, 'UTC'),
                500
            )
        );
    }

    public static function boundaries(): array
    {
        return [
            ['2025-12-31 23:59:59', null, 750],
            ['2026-01-01 00:00:00', null, 0],
            ['2026-03-31 23:59:59', null, 0],
            ['2026-04-01 00:00:00', null, 750],
            ['2026-02-01 00:00:00', '2026-02-01 00:00:00', 750],
        ];
    }

    public function test_invalid_rate(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new CommissionRatePolicy())->validate(10001);
    }

    public function test_negative_amount(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new CommissionRatePolicy())->calculate(-1, 500);
    }
}