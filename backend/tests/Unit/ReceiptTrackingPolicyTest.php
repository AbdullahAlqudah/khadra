<?php

namespace Tests\Unit;

use App\Modules\Inventory\Services\ReceiptTrackingPolicy;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class ReceiptTrackingPolicyTest extends TestCase
{
    #[DataProvider('receipts')]
    public function test_tracking_policy(
        int $onHand,
        int $accepted,
        int $batches,
        int $reserved,
        int $allocated,
        bool $expected
    ): void {
        $this->assertSame(
            $expected,
            (new ReceiptTrackingPolicy())->permits(
                $onHand,
                $accepted,
                $batches,
                $reserved,
                $allocated
            )
        );
    }

    public static function receipts(): array
    {
        return [
            'first tracked receipt' =>
                [1000, 1000, 0, 0, 0, true],

            'existing tracked stock' =>
                [2000, 1000, 1000, 0, 0, true],

            'mixed stock rejected' =>
                [2000, 1000, 500, 0, 0, false],

            'legacy reservation rejected' =>
                [2000, 1000, 1000, 500, 0, false],

            'allocated reservation allowed' =>
                [2000, 1000, 1000, 500, 500, true],

            'zero receipt rejected' =>
                [1000, 0, 1000, 0, 0, false],

            'negative receipt rejected' =>
                [1000, -1, 1000, 0, 0, false],

            'invalid resulting balance' =>
                [500, 1000, 0, 0, 0, false],

            'excess reservation' =>
                [2000, 1000, 1000, 1500, 1500, false],

            'negative allocation' =>
                [1000, 1000, 0, 0, -1, false],

            'negative batch quantity' =>
                [1000, 1000, -1, 0, 0, false],

            'excess allocated quantity' =>
                [2000, 1000, 1000, 500, 600, false],
        ];
    }
}