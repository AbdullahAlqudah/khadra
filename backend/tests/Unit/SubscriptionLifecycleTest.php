<?php

namespace Tests\Unit;

use App\Modules\Subscriptions\Services\SubscriptionLifecycle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SubscriptionLifecycleTest extends TestCase
{
    #[DataProvider('transitions')]
    public function test_transition(
        string $from,
        string $to,
        bool $expected
    ): void {
        $this->assertSame(
            $expected,
            (new SubscriptionLifecycle())->canTransition($from, $to)
        );
    }

    public static function transitions(): array
    {
        return [
            ['pending', 'active', true],
            ['pending', 'cancelled', true],
            ['pending', 'expired', false],
            ['active', 'expired', true],
            ['active', 'cancelled', true],
            ['active', 'pending', false],
            ['expired', 'active', false],
            ['expired', 'pending', false],
            ['cancelled', 'active', false],
            ['cancelled', 'pending', false],
            ['cancelled', 'cancelled', true],
            ['expired', 'expired', true],
            ['invalid', 'active', false],
            ['invalid', 'invalid', false],
        ];
    }
}