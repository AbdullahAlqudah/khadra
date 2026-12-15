<?php

namespace App\Modules\Finance\Services;

use Illuminate\Support\Facades\DB;

class FinanceReconciliationService
{
    public function inspect(): array
    {
        return DB::transaction(function () {
            $checks = [
                'unbalanced_journal_entries' =>
                    DB::table('marketplace_journal_entries as e')
                        ->leftJoin(
                            'marketplace_journal_lines as l',
                            'l.entry_id',
                            '=',
                            'e.id'
                        )
                        ->whereNotNull('e.posted_at')
                        ->groupBy('e.id')
                        ->select('e.id')
                        ->havingRaw(
                            'COUNT(l.id) < 2 OR
                             COALESCE(SUM(l.debit_minor), 0) <>
                             COALESCE(SUM(l.credit_minor), 0)'
                        ),

                'invalid_journal_lines' =>
                    DB::table('marketplace_journal_lines')
                        ->whereRaw(
                            '(debit_minor > 0 AND credit_minor > 0)
                             OR (debit_minor = 0 AND credit_minor = 0)
                             OR debit_minor < 0 OR credit_minor < 0'
                        )
                        ->select('id'),

                'invalid_settlement_amounts' =>
                    DB::table('marketplace_settlements')
                        ->whereRaw(
                            'CAST(gross_minor AS DECIMAL(30,0)) <>
                             CAST(refund_minor AS DECIMAL(30,0)) +
                             CAST(commission_minor AS DECIMAL(30,0)) +
                             CAST(net_minor AS DECIMAL(30,0))
                             OR refund_minor > gross_minor
                             OR commission_bps > 10000
                             OR commission_bps < 0
                             OR commission_minor <>
                                FLOOR((
                                    (
                                        CAST(gross_minor AS DECIMAL(30,0)) -
                                        CAST(refund_minor AS DECIMAL(30,0))
                                    ) * commission_bps + 5000
                                ) / 10000)'
                        )
                        ->select('id'),

                'settlement_payment_mismatch' =>
                    DB::table('marketplace_settlements as s')
                        ->join(
                            'marketplace_payment_attempts as p',
                            'p.id',
                            '=',
                            's.payment_attempt_id'
                        )
                        ->join(
                            'marketplace_shipments as shipment',
                            'shipment.id',
                            '=',
                            's.marketplace_shipment_id'
                        )
                        ->where(function ($q) {
                            $q->whereColumn('s.currency', '!=', 'p.currency')
                                ->orWhereColumn(
                                    'shipment.marketplace_order_id',
                                    '!=',
                                    'p.marketplace_order_id'
                                )
                                ->orWhere('p.status', '!=', 'captured');
                        })
                        ->select('s.id'),

                'multiple_captures_per_order' =>
                    DB::table('marketplace_payment_attempts')
                        ->where('status', 'captured')
                        ->groupBy('marketplace_order_id')
                        ->havingRaw('COUNT(*) > 1')
                        ->select('marketplace_order_id'),

                'capture_order_amount_mismatch' =>
                    DB::table('marketplace_payment_attempts as p')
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
                        ->where(function ($q) {
                            $q->whereColumn('p.amount_minor', '!=', 'o.total_minor')
                                ->orWhereColumn('p.currency', '!=', 'c.code');
                        })
                        ->select('p.id'),

                'refund_capture_exceeded' =>
                    DB::table('marketplace_returns as r')
                        ->join(
                            'marketplace_payment_attempts as p',
                            'p.id',
                            '=',
                            'r.payment_attempt_id'
                        )
                        ->where('r.status', 'refunded')
                        ->groupBy('p.id', 'p.amount_minor')
                        ->havingRaw('SUM(r.refund_minor) > p.amount_minor')
                        ->select('p.id'),

                'refund_payment_mismatch' =>
                    DB::table('marketplace_returns as r')
                        ->join(
                            'marketplace_order_lines as l',
                            'l.id',
                            '=',
                            'r.marketplace_order_line_id'
                        )
                        ->leftJoin(
                            'marketplace_payment_attempts as p',
                            'p.id',
                            '=',
                            'r.payment_attempt_id'
                        )
                        ->where('r.status', 'refunded')
                        ->where(function ($q) {
                            $q->whereNull('p.id')
                                ->orWhere('p.status', '!=', 'captured')
                                ->orWhereColumn(
                                    'p.marketplace_order_id',
                                    '!=',
                                    'l.marketplace_order_id'
                                )
                                ->orWhereColumn(
                                    'p.currency',
                                    '!=',
                                    'r.currency'
                                )
                                ->orWhereRaw(
                                    'r.refund_minor <>
                                     l.unit_price_minor * r.quantity'
                                );
                        })
                        ->select('r.id'),
            ];

            $results = [];

            foreach ($checks as $name => $query) {
                $count = DB::query()
                    ->fromSub(clone $query, 'issues')
                    ->count();

                $results[] = [
                    'check' => $name,
                    'passed' => $count === 0,
                    'issue_count' => $count,
                    'sample' => (clone $query)->limit(20)->get(),
                ];
            }

            return [
                'checked_at' => now()->utc()->toIso8601String(),
                'passed' => collect($results)->every('passed', true),
                'checks' => $results,
                'scope' => 'Internal marketplace consistency only',
                'notice' => 'No records were changed.',
            ];
        });
    }
}