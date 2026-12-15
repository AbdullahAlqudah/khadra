<?php

namespace App\Modules\Commerce\Services;

use Illuminate\Support\Facades\DB;

final class CommerceFinancialReconciliation
{
    public function __construct(
        private readonly MarketplaceJournalService $journal,
        private readonly CommerceIntegrityRules $rules
    ) {}

    public function inspect(): array
    {
        return DB::transaction(function (): array {
            $violations = [];

            $journal = $this->journal->reconcile(false);

            foreach (['missing', 'mismatched', 'orphaned'] as $key) {
                if (($journal[$key] ?? 0) > 0) {
                    $violations[] = [
                        'type' => 'journal_'.$key,
                        'count' => $journal[$key],
                    ];
                }
            }

            $captures = DB::table('marketplace_payment_attempts')
                ->where('status', 'captured');

            $refunds = DB::table('marketplace_returns')
                ->where('status', 'refunded')
                ->groupBy('payment_attempt_id')
                ->select('payment_attempt_id')
                ->selectRaw('SUM(refund_minor) AS total_refunded');

            $overRefunded = DB::table('marketplace_payment_attempts as p')
                ->joinSub(
                    $refunds,
                    'r',
                    'r.payment_attempt_id',
                    '=',
                    'p.id'
                )
                ->whereColumn('r.total_refunded', '>', 'p.amount_minor')
                ->count();

            $this->addViolation(
                $violations,
                'refund_exceeds_capture',
                $overRefunded
            );

            $invalidRefunds = DB::table('marketplace_returns as r')
                ->leftJoin(
                    'marketplace_payment_attempts as p',
                    'p.id',
                    '=',
                    'r.payment_attempt_id'
                )
                ->where('r.status', 'refunded')
                ->where(function ($query) {
                    $query->whereNull('p.id')
                        ->orWhere('p.status', '!=', 'captured')
                        ->orWhereNull('r.refund_minor')
                        ->orWhere('r.refund_minor', '<=', 0)
                        ->orWhereNull('r.currency')
                        ->orWhereColumn('r.currency', '!=', 'p.currency');
                })
                ->count();

            $this->addViolation(
                $violations,
                'invalid_refund_payment',
                $invalidRefunds
            );

            $invalidCaptures = DB::table('marketplace_payment_attempts as p')
                ->join(
                    'marketplace_orders as o',
                    'o.id',
                    '=',
                    'p.marketplace_order_id'
                )
                ->join(
                    'currencies as c',
                    'c.id',
                    '=',
                    'o.currency_id'
                )
                ->where('p.status', 'captured')
                ->where(function ($query) {
                    $query->whereColumn('p.amount_minor', '!=', 'o.total_minor')
                        ->orWhereColumn('p.currency', '!=', 'c.code')
                        ->orWhere('p.amount_minor', '<=', 0)
                        ->orWhereNull('p.captured_at');
                })
                ->count();

            $this->addViolation(
                $violations,
                'invalid_capture',
                $invalidCaptures
            );

            $multipleCaptures = (clone $captures)
                ->select('marketplace_order_id')
                ->groupBy('marketplace_order_id')
                ->havingRaw('COUNT(*) > 1');

            $this->addViolation(
                $violations,
                'multiple_order_captures',
                DB::query()
                    ->fromSub($multipleCaptures, 'duplicates')
                    ->count()
            );

            $invalidSettlements = 0;

            DB::table('marketplace_settlements')
                ->select([
                    'id',
                    'gross_minor',
                    'refund_minor',
                    'commission_minor',
                    'net_minor',
                ])
                ->chunkById(200, function ($rows) use (&$invalidSettlements) {
                    foreach ($rows as $row) {
                        if (!$this->rules->settlementBalanced(
                            (int) $row->gross_minor,
                            (int) $row->commission_minor,
                            (int) $row->refund_minor,
                            (int) $row->net_minor
                        )) {
                            $invalidSettlements++;
                        }
                    }
                });

            $this->addViolation(
                $violations,
                'invalid_settlement_arithmetic',
                $invalidSettlements
            );

            $unbalanced = DB::table('marketplace_journal_lines')
                ->select('entry_id')
                ->groupBy('entry_id')
                ->havingRaw('SUM(debit_minor) <> SUM(credit_minor)');

            $this->addViolation(
                $violations,
                'unbalanced_journal',
                DB::query()
                    ->fromSub($unbalanced, 'unbalanced_entries')
                    ->count()
            );

            $invalidLines = DB::table('marketplace_journal_lines')
                ->where(function ($query) {
                    $query->where('debit_minor', '<', 0)
                        ->orWhere('credit_minor', '<', 0)
                        ->orWhere(function ($both) {
                            $both->where('debit_minor', '>', 0)
                                ->where('credit_minor', '>', 0);
                        })
                        ->orWhere(function ($zero) {
                            $zero->where('debit_minor', 0)
                                ->where('credit_minor', 0);
                        });
                })
                ->count();

            $this->addViolation(
                $violations,
                'invalid_journal_line',
                $invalidLines
            );

            return [
                'healthy' => $violations === [],
                'captured_payments' => (clone $captures)->count(),
                'refunded_returns' => DB::table('marketplace_returns')
                    ->where('status', 'refunded')->count(),
                'settlements' => DB::table('marketplace_settlements')->count(),
                'journal_entries' => DB::table('marketplace_journal_entries')->count(),
                'journal' => $journal,
                'violations' => $violations,
                'checked_at' => now()->utc()->toISOString(),
            ];
        }, 3);
    }

    private function addViolation(
        array &$violations,
        string $type,
        int $count
    ): void {
        if ($count > 0) {
            $violations[] = [
                'type' => $type,
                'count' => $count,
            ];
        }
    }
}