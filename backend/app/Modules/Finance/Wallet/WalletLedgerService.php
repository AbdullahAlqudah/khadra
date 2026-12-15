<?php

namespace App\Modules\Finance\Wallet;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class WalletLedgerService
{
    public function __construct(
        private readonly WalletLedgerPolicy $policy
    ) {
    }

    public function openSandboxAccount(
        int $userId,
        int $currencyId
    ): object {
        $this->assertSandbox();

        return DB::transaction(function () use (
            $userId,
            $currencyId
        ) {
            abort_unless(
                DB::table('users')
                    ->where('id', $userId)
                    ->lockForUpdate()
                    ->first(),
                404
            );

            abort_unless(
                DB::table('currencies')
                    ->where('id', $currencyId)
                    ->where('is_active', true)
                    ->exists(),
                422
            );

            DB::table('wallet_ledger_accounts')->upsert([[
                'public_id' => (string) Str::ulid(),
                'user_id' => $userId,
                'currency_id' => $currencyId,
                'mode' => 'sandbox',
                'status' => 'active',
                'balance_minor' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]], [
                'user_id',
                'currency_id',
                'mode',
            ], ['user_id']);

            return DB::table('wallet_ledger_accounts')
                ->where('user_id', $userId)
                ->where('currency_id', $currencyId)
                ->where('mode', 'sandbox')
                ->first();
        }, 3);
    }

    public function transfer(
        int $sourceId,
        int $destinationId,
        int $amount,
        string $operationKey,
        string $sourceType,
        string $sourceReference
    ): object {
        $this->assertSandbox();

        if (
            $sourceId <= 0
            || $destinationId <= 0
            || $sourceId === $destinationId
            || $amount <= 0
            || $amount > WalletLedgerPolicy::MAX_AMOUNT
            || !preg_match(
                '/^[A-Za-z0-9:_-]{8,100}$/D',
                $operationKey
            )
            || !preg_match(
                '/^[a-z0-9_]{1,50}$/D',
                $sourceType
            )
            || trim($sourceReference) === ''
            || strlen($sourceReference) > 100
        ) {
            $this->reject('Invalid wallet operation.');
        }

        $digest = $this->policy->digest(
            $sourceId,
            $destinationId,
            $amount,
            $sourceType,
            $sourceReference
        );

        return DB::transaction(function () use (
            $sourceId,
            $destinationId,
            $amount,
            $operationKey,
            $sourceType,
            $sourceReference,
            $digest
        ) {
            $accounts = DB::table('wallet_ledger_accounts')
                ->whereIn('id', [
                    $sourceId,
                    $destinationId,
                ])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $source = $accounts->get($sourceId);
            $destination = $accounts->get($destinationId);

            abort_unless($source && $destination, 404);

            $existing = DB::table(
                'wallet_ledger_transactions'
            )
                ->where('operation_key', $operationKey)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if (!hash_equals(
                    $existing->request_digest,
                    $digest
                )) {
                    $this->reject(
                        'Operation key is already in use.'
                    );
                }

                return $existing;
            }

            if (!$this->policy->compatible(
                $source,
                $destination
            )) {
                $this->reject(
                    'Wallet accounts are incompatible.'
                );
            }

            try {
                $balances = $this->policy->balances(
                    (int) $source->balance_minor,
                    (int) $destination->balance_minor,
                    $amount
                );
            } catch (InvalidArgumentException $exception) {
                $this->reject($exception->getMessage());
            }

            $transactionId = DB::table(
                'wallet_ledger_transactions'
            )->insertGetId([
                'public_id' => (string) Str::ulid(),
                'operation_key' => $operationKey,
                'request_digest' => $digest,
                'currency_id' => $source->currency_id,
                'mode' => 'sandbox',
                'amount_minor' => $amount,
                'source_type' => $sourceType,
                'source_reference' => $sourceReference,
                'posted_at' => now(),
            ]);

            DB::table('wallet_ledger_entries')->insert([
                [
                    'transaction_id' => $transactionId,
                    'account_id' => $sourceId,
                    'direction' => 'debit',
                    'amount_minor' => $amount,
                    'balance_after_minor' => $balances['source'],
                    'created_at' => now(),
                ],
                [
                    'transaction_id' => $transactionId,
                    'account_id' => $destinationId,
                    'direction' => 'credit',
                    'amount_minor' => $amount,
                    'balance_after_minor' => $balances['destination'],
                    'created_at' => now(),
                ],
            ]);

            DB::table('wallet_ledger_accounts')
                ->where('id', $sourceId)
                ->update([
                    'balance_minor' => $balances['source'],
                    'updated_at' => now(),
                ]);

            DB::table('wallet_ledger_accounts')
                ->where('id', $destinationId)
                ->update([
                    'balance_minor' => $balances['destination'],
                    'updated_at' => now(),
                ]);

            return DB::table('wallet_ledger_transactions')
                ->where('id', $transactionId)
                ->first();
        }, 3);
    }

    private function assertSandbox(): void
    {
        abort_unless(
            app()->environment(['local', 'testing'])
            && config('khadra-wallet.sandbox_enabled') === true,
            503,
            'Wallet posting is unavailable.'
        );
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages([
            'wallet' => $message,
        ]);
    }
}