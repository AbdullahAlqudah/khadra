<?php

namespace Tests\Unit;

use App\Modules\Finance\Wallet\WalletBalanceReplayPolicy;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class WalletBalanceReplayTest extends TestCase
{
    public function test_credit_replays_correctly(): void
    {
        $this->assertSame(
            100,
            (new WalletBalanceReplayPolicy())
                ->apply(0, 'credit', 100, 100)
        );
    }

    public function test_debit_replays_correctly(): void
    {
        $this->assertSame(
            50,
            (new WalletBalanceReplayPolicy())
                ->apply(100, 'debit', 50, 50)
        );
    }

    public function test_full_debit_is_allowed(): void
    {
        $this->assertSame(
            0,
            (new WalletBalanceReplayPolicy())
                ->apply(100, 'debit', 100, 0)
        );
    }

    public function test_wrong_recorded_balance_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new WalletBalanceReplayPolicy())
            ->apply(100, 'credit', 100, 300);
    }

    public function test_negative_balance_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new WalletBalanceReplayPolicy())
            ->apply(100, 'debit', 200, -100);
    }

    public function test_invalid_direction_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new WalletBalanceReplayPolicy())
            ->apply(100, 'unknown', 10, 110);
    }

    public function test_zero_entry_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new WalletBalanceReplayPolicy())
            ->apply(100, 'credit', 0, 100);
    }

    public function test_limit_is_enforced(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new WalletBalanceReplayPolicy())
            ->apply(
                1000000000000,
                'credit',
                1,
                1000000000001
            );
    }
}