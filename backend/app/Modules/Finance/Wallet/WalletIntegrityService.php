<?php

namespace App\Modules\Finance\Wallet;

use Illuminate\Support\Facades\DB;

final class WalletIntegrityService
{
    public function inspect(): array
    {
        return DB::transaction(function (): array {
            $invalidTransactions = DB::query()
                ->fromSub(
                    DB::table('wallet_ledger_transactions as t')
                        ->leftJoin(
                            'wallet_ledger_entries as e',
                            'e.transaction_id',
                            '=',
                            't.id'
                        )
                        ->groupBy('t.id', 't.amount_minor')
                        ->select('t.id')
                        ->havingRaw(
                            'COUNT(e.id) <> 2
                            OR SUM(CASE WHEN e.direction = ?
                                THEN e.amount_minor ELSE 0 END)
                                <> t.amount_minor
                            OR SUM(CASE WHEN e.direction = ?
                                THEN e.amount_minor ELSE 0 END)
                                <> t.amount_minor',
                            ['debit', 'credit']
                        ),
                    'invalid_transactions'
                )
                ->count();

            $invalidBalances = DB::query()
                ->fromSub(
                    DB::table('wallet_ledger_accounts as a')
                        ->leftJoin(
                            'wallet_ledger_entries as e',
                            'e.account_id',
                            '=',
                            'a.id'
                        )
                        ->groupBy('a.id', 'a.balance_minor')
                        ->select('a.id')
                        ->havingRaw(
                            'COALESCE(SUM(
                                CASE
                                    WHEN e.direction = ?
                                        THEN CAST(e.amount_minor AS DECIMAL(30,0))
                                    WHEN e.direction = ?
                                        THEN -CAST(e.amount_minor AS DECIMAL(30,0))
                                    ELSE 0
                                END
                            ), 0) <> a.balance_minor',
                            ['credit', 'debit']
                        ),
                    'invalid_balances'
                )
                ->count();

            $invalidCurrencies = DB::table(
                'wallet_ledger_entries as e'
            )
                ->join(
                    'wallet_ledger_transactions as t',
                    't.id',
                    '=',
                    'e.transaction_id'
                )
                ->join(
                    'wallet_ledger_accounts as a',
                    'a.id',
                    '=',
                    'e.account_id'
                )
                ->where(function ($query) {
                    $query->whereColumn(
                        'a.currency_id',
                        '!=',
                        't.currency_id'
                    )->orWhereColumn(
                        'a.mode',
                        '!=',
                        't.mode'
                    );
                })
                ->count();

            $liveTransactions = DB::table(
                'wallet_ledger_transactions'
            )->where('mode', '!=', 'sandbox')->count();

            $violations = [
                'unbalanced_transactions' => $invalidTransactions,
                'incorrect_account_balances' => $invalidBalances,
                'currency_or_mode_mismatch' => $invalidCurrencies,
                'unauthorized_live_transactions' => $liveTransactions,
            ];

            return [
                'healthy' => array_sum($violations) === 0,
                'violations' => $violations,
                'accounts' => DB::table(
                    'wallet_ledger_accounts'
                )->count(),
                'transactions' => DB::table(
                    'wallet_ledger_transactions'
                )->count(),
                'live_enabled' => false,
                'checked_at' => now()->toISOString(),
            ];
        });
    }
}