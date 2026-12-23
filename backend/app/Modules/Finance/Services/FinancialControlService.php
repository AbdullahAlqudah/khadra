<?php

namespace App\Modules\Finance\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class FinancialControlService
{
    private function paymentTotals(): Builder
    {
        return DB::table('procurement_payment_records')
            ->groupBy('procurement_payable_id')
            ->select('procurement_payable_id')
            ->selectRaw("
                SUM(CASE WHEN status = 'confirmed'
                    THEN amount_minor ELSE 0 END) AS confirmed_minor,
                SUM(CASE WHEN status = 'pending_review'
                    THEN amount_minor ELSE 0 END) AS pending_minor,
                SUM(CASE WHEN status = 'pending_review'
                    THEN 1 ELSE 0 END) AS pending_count,
                SUM(CASE WHEN status = 'confirmed' AND
                    (
                        reviewed_by IS NULL
                        OR reviewed_by = submitted_by
                        OR reviewed_at IS NULL
                        OR payment_channel <> 'direct'
                        OR external_reference IS NULL
                        OR TRIM(external_reference) = ''
                    )
                    THEN 1 ELSE 0 END) AS review_issues
            ");
    }

    private function payables(): Builder
    {
        return DB::table('procurement_payables as p')
            ->join('purchase_orders as po', 'po.id', '=', 'p.purchase_order_id')
            ->join('organizations as org', 'org.id', '=', 'p.organization_id')
            ->join('currencies as c', 'c.id', '=', 'p.currency_id')
            ->leftJoinSub(
                $this->paymentTotals(),
                'payment',
                'payment.procurement_payable_id',
                '=',
                'p.id'
            )->whereNull('org.deleted_at');
    }

    private function consistentScope(Builder $query): Builder
    {
        return $query
            ->whereColumn('po.organization_id', 'p.organization_id')
            ->whereColumn('po.supplier_profile_id', 'p.supplier_profile_id')
            ->whereColumn('po.currency_id', 'p.currency_id')
            ->whereIn('po.status', [
                'partially_received',
                'received',
            ]);
    }

    private function discrepancy(): string
    {
        return "(
            p.accepted_amount_minor < p.paid_amount_minor
            OR p.accepted_amount_minor <>
                CAST(p.paid_amount_minor AS DECIMAL(65,0))
                + CAST(p.outstanding_amount_minor AS DECIMAL(65,0))
            OR COALESCE(payment.confirmed_minor, 0) <>
                p.paid_amount_minor
            OR COALESCE(payment.pending_minor, 0) >
                p.outstanding_amount_minor
            OR COALESCE(payment.review_issues, 0) > 0
            OR p.status <> CASE
                WHEN p.accepted_amount_minor = 0 THEN 'not_due'
                WHEN p.outstanding_amount_minor = 0 THEN 'paid'
                WHEN p.paid_amount_minor = 0 THEN 'unpaid'
                ELSE 'partially_paid'
            END
        )";
    }

    private function money(object $row, array $fields): object
    {
        foreach ($fields as $field) {
            $row->{$field} = (string) ($row->{$field} ?? 0);
        }

        return $row;
    }

    public function procurement(
        ?string $organization,
        ?string $currency,
        string $filter,
        int $page
    ): array {
        return DB::transaction(function () use (
            $organization, $currency, $filter, $page
        ): array {
            $all = $this->payables();

            if ($organization !== null) {
                abort_unless(
                    DB::table('organizations')
                        ->where('public_id', $organization)
                        ->whereNull('deleted_at')
                        ->exists(),
                    404
                );

                $all->where('org.public_id', $organization);
            }

            if ($currency !== null) {
                $all->where('c.code', $currency);
            }

            $base = $this->consistentScope(clone $all);

            $scopeIssues = (clone $all)->count()
                - (clone $base)->count();

            $difference = $this->discrepancy();

            $summary = (clone $base)
                ->groupBy('c.code', 'c.decimal_places')
                ->select(
                    'c.code as currency',
                    'c.decimal_places'
                )
                ->selectRaw("
                    COUNT(*) AS payable_count,
                    SUM(p.accepted_amount_minor) AS accepted_minor,
                    SUM(p.paid_amount_minor) AS confirmed_paid_minor,
                    SUM(p.outstanding_amount_minor) AS outstanding_minor,
                    SUM(COALESCE(payment.pending_minor, 0)) AS pending_minor,
                    SUM(COALESCE(payment.pending_count, 0)) AS pending_count,
                    SUM(CASE WHEN {$difference} THEN 1 ELSE 0 END)
                        AS exception_count
                ")
                ->orderBy('c.code')
                ->get()
                ->map(fn ($row) => $this->money($row, [
                    'accepted_minor',
                    'confirmed_paid_minor',
                    'outstanding_minor',
                    'pending_minor',
                ]));

            $age = "CASE
                WHEN p.created_at IS NULL
                    OR DATE(p.created_at) > CURRENT_DATE
                    THEN 'unknown'
                WHEN DATEDIFF(CURRENT_DATE, DATE(p.created_at)) <= 30
                    THEN '0_30'
                WHEN DATEDIFF(CURRENT_DATE, DATE(p.created_at)) <= 60
                    THEN '31_60'
                WHEN DATEDIFF(CURRENT_DATE, DATE(p.created_at)) <= 90
                    THEN '61_90'
                ELSE '90_plus'
            END";

            $aging = (clone $base)
                ->where('p.outstanding_amount_minor', '>', 0)
                ->select(
                    'c.code as currency',
                    'c.decimal_places'
                )
                ->selectRaw("{$age} AS age_bucket")
                ->selectRaw('COUNT(*) AS payable_count')
                ->selectRaw(
                    'SUM(p.outstanding_amount_minor) AS outstanding_minor'
                )
                ->groupBy(
                    'c.code',
                    'c.decimal_places',
                    'age_bucket'
                )
                ->get()
                ->map(fn ($row) => $this->money(
                    $row,
                    ['outstanding_minor']
                ));

            $rows = clone $base;

            match ($filter) {
                'open' => $rows->where(
                    'p.outstanding_amount_minor', '>', 0
                ),
                'pending' => $rows->whereRaw(
                    'COALESCE(payment.pending_count, 0) > 0'
                ),
                'exceptions' => $rows->whereRaw($difference),
                default => null,
            };

            $records = $rows->select([
                    'p.public_id',
                    'org.public_id as organization_public_id',
                    'org.legal_name as organization_name',
                    'po.public_id as order_public_id',
                    'po.reference as order_reference',
                    'p.status',
                    'p.created_at',
                    'c.code as currency',
                    'c.decimal_places',
                ])
                ->selectRaw("
                    p.accepted_amount_minor AS accepted_minor,
                    p.paid_amount_minor AS confirmed_paid_minor,
                    p.outstanding_amount_minor AS outstanding_minor,
                    COALESCE(payment.pending_minor, 0) AS pending_minor,
                    COALESCE(payment.pending_count, 0) AS pending_count,
                    CASE WHEN {$difference} THEN 1 ELSE 0 END
                        AS requires_reconciliation
                ")
                ->orderByDesc('p.id')
                ->paginate(20, ['*'], 'page', $page)
                ->through(fn ($row) => $this->money($row, [
                    'accepted_minor',
                    'confirmed_paid_minor',
                    'outstanding_minor',
                    'pending_minor',
                ]));

            return [
                'summary' => $summary,
                'aging' => $aging,
                'records' => $records,
                'scope_issues' => $scopeIssues,
                'aging_basis' => 'payable_creation_date',
                'financial_posting_enabled' => false,
                'checked_at' => now()->toISOString(),
            ];
        });
    }

    public function marketplace(): array
    {
        return DB::transaction(function (): array {
            $credits = DB::table('marketplace_credit_notes')
                ->groupBy('marketplace_invoice_id')
                ->select('marketplace_invoice_id')
                ->selectRaw('SUM(amount_minor) AS credit_minor');

            $documents = DB::table('marketplace_invoices as i')
                ->leftJoinSub(
                    $credits,
                    'credit',
                    'credit.marketplace_invoice_id',
                    '=',
                    'i.id'
                )
                ->groupBy(
                    'i.currency',
                    'i.currency_decimals',
                    'i.provider'
                )
                ->select(
                    'i.currency',
                    'i.currency_decimals as decimal_places',
                    'i.provider'
                )
                ->selectRaw('COUNT(*) AS document_count')
                ->selectRaw('SUM(i.total_minor) AS invoiced_minor')
                ->selectRaw(
                    'SUM(COALESCE(credit.credit_minor, 0)) AS credit_minor'
                )
                ->get()
                ->map(fn ($row) => $this->money($row, [
                    'invoiced_minor',
                    'credit_minor',
                ]));

            $settlements = DB::table('marketplace_settlements as s')
                ->join(
                    'marketplace_payment_attempts as payment',
                    'payment.id',
                    '=',
                    's.payment_attempt_id'
                )
                ->groupBy(
                    's.currency',
                    's.currency_decimals',
                    'payment.provider'
                )
                ->select(
                    's.currency',
                    's.currency_decimals as decimal_places',
                    'payment.provider'
                )
                ->selectRaw("
                    COUNT(*) AS settlement_count,
                    SUM(s.gross_minor) AS gross_minor,
                    SUM(s.refund_minor) AS refund_minor,
                    SUM(s.commission_minor) AS commission_minor,
                    SUM(s.net_minor) AS net_minor
                ")
                ->get()
                ->map(fn ($row) => $this->money($row, [
                    'gross_minor',
                    'refund_minor',
                    'commission_minor',
                    'net_minor',
                ]));

            $missingInvoices = DB::table('marketplace_orders as o')
                ->join(
                    'marketplace_payment_attempts as p',
                    'p.marketplace_order_id',
                    '=',
                    'o.id'
                )
                ->leftJoin(
                    'marketplace_invoices as i',
                    'i.marketplace_order_id',
                    '=',
                    'o.id'
                )
                ->where('o.status', 'paid')
                ->where('p.provider', 'sandbox')
                ->where('p.status', 'captured')
                ->whereNull('i.id')
                ->distinct()
                ->count('o.id');

            $missingCredits = DB::table('marketplace_returns as r')
                ->leftJoin(
                    'marketplace_credit_notes as c',
                    'c.marketplace_return_id',
                    '=',
                    'r.id'
                )
                ->where('r.status', 'refunded')
                ->whereNull('c.id')
                ->count();

            $settlementReview = DB::table('marketplace_shipments as s')
                ->join(
                    'marketplace_orders as o',
                    'o.id',
                    '=',
                    's.marketplace_order_id'
                )
                ->leftJoin(
                    'marketplace_settlements as recorded',
                    'recorded.marketplace_shipment_id',
                    '=',
                    's.id'
                )
                ->where('o.status', 'paid')
                ->whereNotNull('s.delivered_at')
                ->whereNotNull('s.return_deadline')
                ->whereNotNull('s.commission_bps')
                ->where('s.return_deadline', '<=', now()->utc())
                ->whereNull('recorded.id')
                ->count();

            $transfers = DB::table('payment_transfer_records')
                ->whereIn('status', [
                    'submitted',
                    'under_review',
                    'statement_matched',
                ])
                ->count();

            return [
                'documents' => $documents,
                'settlements' => $settlements,
                'queues' => [
                    'missing_invoices' => $missingInvoices,
                    'missing_credit_notes' => $missingCredits,
                    'settlement_review' => $settlementReview,
                    'transfer_review' => $transfers,
                ],
                'financial_posting_enabled' => false,
                'checked_at' => now()->toISOString(),
            ];
        });
    }
}