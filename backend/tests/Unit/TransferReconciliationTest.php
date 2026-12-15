<?php

namespace Tests\Unit;

use App\Modules\Commerce\Payments\TransferLifecycle;
use App\Modules\Commerce\Payments\TransferStatementPolicy;
use PHPUnit\Framework\TestCase;

class TransferReconciliationTest extends TestCase
{
    private function expected(): array
    {
        return [
            'provider' => 'cliq',
            'receiving_account_id' => 'account-test',
            'reference' => 'REF-123456',
            'amount_minor' => 12500,
            'currency' => 'JOD',
        ];
    }

    private function statement(): array
    {
        return array_merge($this->expected(), [
            'direction' => 'credit',
            'status' => 'booked',
            'statement_reference' => 'BANK-TX-123456',
        ]);
    }

    public function test_valid_statement_matches(): void
    {
        $this->assertTrue(
            (new TransferStatementPolicy())->matches(
                $this->expected(),
                $this->statement()
            )
        );
    }

    public function test_wrong_amount_is_rejected(): void
    {
        $statement = $this->statement();
        $statement['amount_minor'] = 12000;

        $this->assertFalse(
            (new TransferStatementPolicy())->matches(
                $this->expected(),
                $statement
            )
        );
    }

    public function test_wrong_currency_is_rejected(): void
    {
        $statement = $this->statement();
        $statement['currency'] = 'USD';

        $this->assertFalse(
            (new TransferStatementPolicy())->matches(
                $this->expected(),
                $statement
            )
        );
    }

    public function test_wrong_account_is_rejected(): void
    {
        $statement = $this->statement();
        $statement['receiving_account_id'] = 'another-account';

        $this->assertFalse(
            (new TransferStatementPolicy())->matches(
                $this->expected(),
                $statement
            )
        );
    }

    public function test_wrong_reference_is_rejected(): void
    {
        $statement = $this->statement();
        $statement['reference'] = 'REF-999999';

        $this->assertFalse(
            (new TransferStatementPolicy())->matches(
                $this->expected(),
                $statement
            )
        );
    }

    public function test_pending_statement_is_rejected(): void
    {
        $statement = $this->statement();
        $statement['status'] = 'pending';

        $this->assertFalse(
            (new TransferStatementPolicy())->matches(
                $this->expected(),
                $statement
            )
        );
    }

    public function test_debit_is_not_collection(): void
    {
        $statement = $this->statement();
        $statement['direction'] = 'debit';

        $this->assertFalse(
            (new TransferStatementPolicy())->matches(
                $this->expected(),
                $statement
            )
        );
    }

    public function test_missing_bank_reference_is_rejected(): void
    {
        $statement = $this->statement();
        unset($statement['statement_reference']);

        $this->assertFalse(
            (new TransferStatementPolicy())->matches(
                $this->expected(),
                $statement
            )
        );
    }

    public function test_transfer_lifecycle(): void
    {
        $policy = new TransferLifecycle();

        $this->assertTrue(
            $policy->allows('submitted', 'under_review')
        );

        $this->assertTrue(
            $policy->allows('under_review', 'statement_matched')
        );

        $this->assertTrue(
            $policy->allows('statement_matched', 'reconciled')
        );

        $this->assertFalse(
            $policy->allows('submitted', 'reconciled')
        );

        $this->assertFalse(
            $policy->allows('rejected', 'reconciled')
        );

        $this->assertFalse(
            $policy->allows('reconciled', 'submitted')
        );
    }

    public function test_unreconciled_transfer_is_not_revenue(): void
    {
        $policy = new TransferLifecycle();

        foreach ([
            'submitted',
            'under_review',
            'statement_matched',
            'rejected',
        ] as $status) {
            $this->assertFalse(
                $policy->collected($status)
            );
        }

        $this->assertTrue(
            $policy->collected('reconciled')
        );
    }
}