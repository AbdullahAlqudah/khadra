<?php

namespace Tests\Unit;

use App\Modules\Finance\Wallet\WalletLedgerPolicy;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class WalletLedgerTest extends TestCase
{
    public function test_transfer_preserves_total_balance(): void
    {
        $result = (new WalletLedgerPolicy())
            ->balances(1000, 200, 300);

        $this->assertSame([
            'source' => 700,
            'destination' => 500,
        ], $result);

        $this->assertSame(1200, array_sum($result));
    }

    public function test_full_balance_can_be_transferred(): void
    {
        $this->assertSame([
            'source' => 0,
            'destination' => 1000,
        ], (new WalletLedgerPolicy())->balances(
            1000, 0, 1000
        ));
    }

    public function test_insufficient_balance_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new WalletLedgerPolicy())->balances(100, 0, 101);
    }

    public function test_zero_amount_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new WalletLedgerPolicy())->balances(100, 0, 0);
    }

    public function test_negative_amount_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new WalletLedgerPolicy())->balances(100, 0, -10);
    }

    public function test_negative_balance_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new WalletLedgerPolicy())->balances(-100, 0, 10);
    }

    public function test_balance_limit_is_enforced(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new WalletLedgerPolicy())->balances(
            100,
            WalletLedgerPolicy::MAX_AMOUNT,
            1
        );
    }

    private function account(int $id): object
    {
        return (object) [
            'id' => $id,
            'currency_id' => 1,
            'mode' => 'sandbox',
            'status' => 'active',
        ];
    }

    public function test_compatible_accounts_are_allowed(): void
    {
        $this->assertTrue(
            (new WalletLedgerPolicy())->compatible(
                $this->account(1),
                $this->account(2)
            )
        );
    }

    public function test_cross_currency_transfer_is_rejected(): void
    {
        $destination = $this->account(2);
        $destination->currency_id = 2;

        $this->assertFalse(
            (new WalletLedgerPolicy())->compatible(
                $this->account(1),
                $destination
            )
        );
    }

    public function test_live_account_is_rejected(): void
    {
        $destination = $this->account(2);
        $destination->mode = 'live';

        $this->assertFalse(
            (new WalletLedgerPolicy())->compatible(
                $this->account(1),
                $destination
            )
        );
    }

    public function test_frozen_account_is_rejected(): void
    {
        $destination = $this->account(2);
        $destination->status = 'frozen';

        $this->assertFalse(
            (new WalletLedgerPolicy())->compatible(
                $this->account(1),
                $destination
            )
        );
    }

    public function test_same_account_is_rejected(): void
    {
        $this->assertFalse(
            (new WalletLedgerPolicy())->compatible(
                $this->account(1),
                $this->account(1)
            )
        );
    }

    public function test_operation_digest_is_deterministic(): void
    {
        $policy = new WalletLedgerPolicy();

        $this->assertSame(
            $policy->digest(1, 2, 100, 'order', 'abc'),
            $policy->digest(1, 2, 100, 'order', 'abc')
        );
    }

    public function test_changed_amount_changes_digest(): void
    {
        $policy = new WalletLedgerPolicy();

        $this->assertNotSame(
            $policy->digest(1, 2, 100, 'order', 'abc'),
            $policy->digest(1, 2, 200, 'order', 'abc')
        );
    }
}