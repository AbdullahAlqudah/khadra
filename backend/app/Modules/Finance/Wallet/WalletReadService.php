<?php

namespace App\Modules\Finance\Wallet;

use Illuminate\Support\Facades\DB;

final class WalletReadService
{
    public function accounts(int $userId): array
    {
        return DB::table('wallet_ledger_accounts as w')
            ->join('currencies as c', 'c.id', '=', 'w.currency_id')
            ->where('w.user_id', $userId)
            ->orderBy('c.code')
            ->get([
                'w.public_id',
                'w.balance_minor',
                'w.mode',
                'w.status',
                'c.code as currency',
                'c.decimal_places',
            ])
            ->map(fn ($account) => [
                'public_id' => $account->public_id,
                'balance_minor' => (string) $account->balance_minor,
                'mode' => $account->mode,
                'status' => $account->status,
                'currency' => $account->currency,
                'decimal_places' => (int) $account->decimal_places,
            ])
            ->all();
    }

    public function history(
        int $userId,
        string $publicId
    ): array {
        $account = DB::table('wallet_ledger_accounts')
            ->where('user_id', $userId)
            ->where('public_id', $publicId)
            ->first();

        abort_unless($account, 404);

        $history = DB::table('wallet_ledger_entries as e')
            ->join(
                'wallet_ledger_transactions as t',
                't.id',
                '=',
                'e.transaction_id'
            )
            ->where('e.account_id', $account->id)
            ->orderByDesc('e.id')
            ->paginate(25, [
                't.public_id',
                't.source_type',
                'e.direction',
                'e.amount_minor',
                'e.balance_after_minor',
                'e.created_at',
            ]);

        return [
            'data' => collect($history->items())
                ->map(fn ($entry) => [
                    'public_id' => $entry->public_id,
                    'source_type' => $entry->source_type,
                    'direction' => $entry->direction,
                    'amount_minor' => (string) $entry->amount_minor,
                    'balance_after_minor' =>
                        (string) $entry->balance_after_minor,
                    'created_at' => $entry->created_at,
                ])->all(),

            'meta' => [
                'current_page' => $history->currentPage(),
                'last_page' => $history->lastPage(),
                'total' => $history->total(),
            ],
        ];
    }
}