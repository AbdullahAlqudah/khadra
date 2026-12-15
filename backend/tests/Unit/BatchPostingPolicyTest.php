<?php

namespace Tests\Unit;

use App\Modules\Inventory\Services\BatchPostingPolicy;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class BatchPostingPolicyTest extends TestCase
{
    #[DataProvider('adjustments')]
    public function test_adjustment_policy(
        int $onHand,
        int $delta,
        int $batchTotal,
        int $reserved,
        bool $tracked,
        bool $expected
    ): void {
        $this->assertSame(
            $expected,
            (new BatchPostingPolicy())->permitsAdjustment(
                $onHand,
                $delta,
                $batchTotal,
                $reserved,
                $tracked
            )
        );
    }

    public static function adjustments(): array
    {
        return [
            'untracked addition' =>
                [1000, 500, 0, 0, false, true],

            'untracked deduction' =>
                [1000, -500, 0, 0, false, true],

            'negative stock' =>
                [1000, -1001, 0, 0, false, false],

            'reserved stock protected' =>
                [1000, -500, 0, 700, false, false],

            'tracked direct addition blocked' =>
                [1000, 500, 1000, 0, true, false],

            'tracked direct deduction blocked' =>
                [1000, -500, 1000, 0, true, false],

            'batch-aware deduction' =>
                [1000, -500, 500, 0, true, true],

            'batch-aware addition' =>
                [1000, 500, 1500, 0, true, true],

            'depleted batch history protected' =>
                [0, 500, 0, 0, true, false],

            'invalid reservation balance' =>
                [1000, 500, 0, 1500, false, false],

            'negative reservation' =>
                [1000, 500, 0, -1, false, false],

            'negative batch total' =>
                [1000, 500, -1, 0, true, false],

            'maximum stock exceeded' =>
                [1000000000000, 1, 0, 0, false, false],

            'exact reserved quantity remains' =>
                [1000, -500, 0, 500, false, true],
        ];
    }
}