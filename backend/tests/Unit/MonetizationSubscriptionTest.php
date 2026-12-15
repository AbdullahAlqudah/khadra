<?php

namespace Tests\Unit;

use App\Modules\Subscriptions\Services\SubscriptionFeaturePolicy;
use App\Modules\Subscriptions\Services\SubscriptionPeriodPolicy;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class MonetizationSubscriptionTest extends TestCase
{
    #[DataProvider('periods')]
    public function test_billing_period(
        string $start,
        string $interval,
        string $expected
    ): void {
        $this->assertSame(
            $expected,
            (new SubscriptionPeriodPolicy())->end(
                CarbonImmutable::parse($start, 'UTC'),
                $interval
            )->toDateString()
        );
    }

    public static function periods(): array
    {
        return [
            ['2026-01-31', 'monthly', '2026-02-28'],
            ['2024-01-31', 'monthly', '2024-02-29'],
            ['2024-02-29', 'yearly', '2025-02-28'],
            ['2026-12-31', 'monthly', '2027-01-31'],
        ];
    }

    public function test_invalid_interval(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new SubscriptionPeriodPolicy())->end(
            CarbonImmutable::now(),
            'weekly'
        );
    }

    public function test_feature_snapshot(): void
    {
        $policy = new SubscriptionFeaturePolicy();

        $features = $policy->features(
            '[{"feature_code":"reports","feature_limit":5},
              {"feature_code":"catalog","feature_limit":null}]'
        );

        $this->assertSame([
            'reports' => 5,
            'catalog' => null,
        ], $features);

        $this->assertTrue(
            $policy->permits($features, 'reports', 4, 1)
        );

        $this->assertFalse(
            $policy->permits($features, 'reports', 5, 1)
        );

        $this->assertTrue(
            $policy->permits($features, 'catalog', 100, 1)
        );

        $this->assertFalse(
            $policy->permits($features, 'unknown')
        );
    }

    #[DataProvider('invalidSnapshots')]
    public function test_invalid_snapshot(string $json): void
    {
        $this->assertSame(
            [],
            (new SubscriptionFeaturePolicy())->features($json)
        );
    }

    public static function invalidSnapshots(): array
    {
        return [
            ['invalid'],
            ['null'],
            ['{"reports":5}'],
            ['[{"feature_code":"reports"}]'],
            ['[{"feature_code":"reports","feature_limit":-1}]'],
            ['[{"feature_code":"reports","feature_limit":"5"}]'],
            ['[{"feature_code":"reports","feature_limit":5},{"feature_code":"reports","feature_limit":6}]'],
        ];
    }

    public function test_zero_limit(): void
    {
        $this->assertFalse(
            (new SubscriptionFeaturePolicy())->permits(
                ['reports' => 0],
                'reports'
            )
        );
    }

    public function test_expiry_boundary(): void
    {
        config(['app.timezone' => 'UTC']);

        $record = (object) [
            'status' => 'active',
            'starts_at' => '2026-01-01 00:00:00',
            'ends_at' => '2026-02-01 00:00:00',
        ];

        $policy = new SubscriptionPeriodPolicy();

        $this->assertTrue($policy->active(
            $record,
            CarbonImmutable::parse('2026-01-01', 'UTC')
        ));

        $this->assertFalse($policy->active(
            $record,
            CarbonImmutable::parse('2026-02-01', 'UTC')
        ));

        $record->status = 'cancelled';

        $this->assertFalse($policy->active(
            $record,
            CarbonImmutable::parse('2026-01-15', 'UTC')
        ));
    }
}