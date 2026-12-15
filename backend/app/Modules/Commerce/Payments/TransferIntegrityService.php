<?php

namespace App\Modules\Commerce\Payments;

use Illuminate\Support\Facades\DB;

final class TransferIntegrityService
{
    public function inspect(): array
    {
        return DB::transaction(function (): array {
            $transfers = DB::table('payment_transfer_records');

            $unverified = (clone $transfers)
                ->where(function ($query) {
                    $query->whereNull('customer_id')
                        ->orWhereNull('customer_binding_verified_at');
                })
                ->count();

            $ownershipMismatch = DB::table(
                'payment_transfer_records as t'
            )
                ->join(
                    'marketplace_orders as o',
                    'o.id',
                    '=',
                    't.marketplace_order_id'
                )
                ->whereNotNull('t.customer_id')
                ->whereColumn('t.customer_id', '!=', 'o.customer_id')
                ->count();

            $amountMismatch = DB::table(
                'payment_transfer_records as t'
            )
                ->join(
                    'marketplace_orders as o',
                    'o.id',
                    '=',
                    't.marketplace_order_id'
                )
                ->whereColumn('t.amount_minor', '!=', 'o.total_minor')
                ->count();

            $currencyMismatch = DB::table(
                'payment_transfer_records as t'
            )
                ->join(
                    'marketplace_orders as o',
                    'o.id',
                    '=',
                    't.marketplace_order_id'
                )
                ->join('currencies as c', 'c.id', '=', 'o.currency_id')
                ->whereColumn('t.currency', '!=', 'c.code')
                ->count();

            $selfReview = (clone $transfers)
                ->whereNotNull('reviewed_by')
                ->whereColumn('user_id', 'reviewed_by')
                ->count();

            $missingStatement = (clone $transfers)
                ->whereIn('status', [
                    'statement_matched',
                    'reconciled',
                ])
                ->where(function ($query) {
                    $query->whereNull('statement_reference')
                        ->orWhereNull('statement_fingerprint')
                        ->orWhereNull('reviewed_at')
                        ->orWhereNull('reviewed_by');
                })
                ->count();

            $duplicateActiveOrders = DB::query()
                ->fromSub(
                    (clone $transfers)
                        ->select('marketplace_order_id')
                        ->whereIn('status', [
                            'submitted',
                            'under_review',
                            'statement_matched',
                            'reconciled',
                        ])
                        ->groupBy('marketplace_order_id')
                        ->havingRaw('COUNT(*) > 1'),
                    'duplicate_orders'
                )
                ->count();

            $paymentConflicts = DB::table(
                'payment_transfer_records as t'
            )
                ->whereIn('t.status', [
                    'submitted',
                    'under_review',
                    'statement_matched',
                ])
                ->whereExists(function ($query) {
                    $query->selectRaw('1')
                        ->from('marketplace_payment_attempts as p')
                        ->whereColumn(
                            'p.marketplace_order_id',
                            't.marketplace_order_id'
                        )
                        ->whereIn('p.status', [
                            'pending',
                            'captured',
                        ]);
                })
                ->count();

            $violations = [
                'unverified_customer_binding' => $unverified,
                'customer_ownership_mismatch' => $ownershipMismatch,
                'order_amount_mismatch' => $amountMismatch,
                'order_currency_mismatch' => $currencyMismatch,
                'self_review' => $selfReview,
                'missing_statement_details' => $missingStatement,
                'duplicate_active_transfers' => $duplicateActiveOrders,
                'conflicting_payment_attempts' => $paymentConflicts,
            ];

            return [
                'healthy' => array_sum($violations) === 0,
                'violations' => $violations,
                'metrics' => [
                    'total_transfers' => (clone $transfers)->count(),
                    'total_reviews' => DB::table(
                        'payment_transfer_reviews'
                    )->count(),
                    'matched_transfers' => (clone $transfers)
                        ->where('status', 'statement_matched')
                        ->count(),
                    'reconciled_transfers' => (clone $transfers)
                        ->where('status', 'reconciled')
                        ->count(),
                ],
                'financial_posting_enabled' => false,
                'checked_at' => now()->toISOString(),
            ];
        });
    }
}