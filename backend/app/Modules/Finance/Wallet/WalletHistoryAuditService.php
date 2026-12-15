<?php

namespace App\Modules\Finance\Wallet;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class WalletHistoryAuditService
{
    public function __construct(
        private readonly WalletBalanceReplayPolicy $policy
    ) {
    }

    public function inspect(): array
    {
        return DB::transaction(function (): array {
            $checked = 0;
            $invalid = 0;

            DB::table('wallet_ledger_accounts')
                ->orderBy('id')
                ->chunkById(100, function ($accounts) use (
                    &$checked,
                    &$invalid
                ) {
                    foreach ($accounts as $account) {
                        $checked++;
                        $balance = 0;
                        $failed = false;

                        $entries = DB::table(
                            'wallet_ledger_entries'
                        )
                            ->where('account_id', $account->id)
                            ->orderBy('id')
                            ->cursor();

                        foreach ($entries as $entry) {
                            if ($failed) {
                                continue;
                            }

                            try {
                                $balance = $this->policy->apply(
                                    $balance,
                                    $entry->direction,
                                    (int) $entry->amount_minor,
                                    (int) $entry->balance_after_minor
                                );
                            } catch (InvalidArgumentException) {
                                $failed = true;
                            }
                        }

                        if (
                            $failed
                            || $balance !== (int) $account->balance_minor
                        ) {
                            $invalid++;
                        }
                    }
                });

            return [
                'healthy' => $invalid === 0,
                'checked_accounts' => $checked,
                'invalid_accounts' => $invalid,
                'checked_at' => now()->toISOString(),
            ];
        });
    }
}