<?php

namespace App\Modules\Finance\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class FinanceReportingService
{
    private function filters(array $input): array
    {
        return Validator::make($input, [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'currency' => ['nullable', 'regex:/^[A-Z]{3}$/'],
        ])->validate();
    }

    private function period($query, array $filters, string $column)
    {
        return $query
            ->when(
                $filters['from'] ?? null,
                fn ($q, $date) => $q->whereDate($column, '>=', $date)
            )
            ->when(
                $filters['to'] ?? null,
                fn ($q, $date) => $q->whereDate($column, '<=', $date)
            );
    }

    public function overview(array $input): array
    {
        $filters = $this->filters($input);

        $payments = $this->period(
            DB::table('marketplace_payment_attempts')
                ->where('status', 'captured'),
            $filters,
            'captured_at'
        )
            ->when(
                $filters['currency'] ?? null,
                fn ($q, $currency) => $q->where('currency', $currency)
            )
            ->select('currency', 'provider')
            ->selectRaw('COUNT(*) AS payment_count')
            ->selectRaw('SUM(amount_minor) AS captured_minor')
            ->groupBy('currency', 'provider')
            ->get();

        $refunds = $this->period(
            DB::table('marketplace_returns as r')
                ->join(
                    'marketplace_payment_attempts as p',
                    'p.id',
                    '=',
                    'r.payment_attempt_id'
                )
                ->where('r.status', 'refunded'),
            $filters,
            'r.decided_at'
        )
            ->when(
                $filters['currency'] ?? null,
                fn ($q, $currency) => $q->where('r.currency', $currency)
            )
            ->select('r.currency', 'p.provider')
            ->selectRaw('COUNT(*) AS refund_count')
            ->selectRaw('SUM(r.refund_minor) AS refunded_minor')
            ->groupBy('r.currency', 'p.provider')
            ->get();

        $settlements = $this->period(
            DB::table('marketplace_settlements as s')
                ->join(
                    'marketplace_payment_attempts as p',
                    'p.id',
                    '=',
                    's.payment_attempt_id'
                ),
            $filters,
            's.recorded_at'
        )
            ->when(
                $filters['currency'] ?? null,
                fn ($q, $currency) => $q->where('s.currency', $currency)
            )
            ->select(
                's.currency',
                's.currency_decimals',
                'p.provider'
            )
            ->selectRaw('COUNT(*) AS settlement_count')
            ->selectRaw('SUM(s.gross_minor) AS gross_minor')
            ->selectRaw('SUM(s.refund_minor) AS refund_minor')
            ->selectRaw('SUM(s.commission_minor) AS commission_minor')
            ->selectRaw('SUM(s.net_minor) AS net_minor')
            ->groupBy(
                's.currency',
                's.currency_decimals',
                'p.provider'
            )
            ->get();

        return [
            'filters' => $filters,
            'currencies' => DB::table('currencies')
                ->get(['code', 'decimal_places']),
            'payments' => $payments,
            'refunds' => $refunds,
            'settlements' => $settlements,
            'notice' => 'Recorded settlements are not confirmed payouts.',
        ];
    }

    public function trialBalance(array $input): array
    {
        $filters = $this->filters($input);

        $query = DB::table('marketplace_journal_lines as l')
            ->join(
                'marketplace_journal_entries as e',
                'e.id',
                '=',
                'l.entry_id'
            )
            ->join(
                'marketplace_journal_accounts as a',
                'a.code',
                '=',
                'l.account_code'
            )
            ->whereNotNull('e.posted_at');

        $accounts = $this->period(
            $query,
            $filters,
            'e.occurred_at'
        )
            ->when(
                $filters['currency'] ?? null,
                fn ($q, $currency) => $q->where('e.currency', $currency)
            )
            ->select(
                'e.currency',
                'a.code',
                'a.name_ar',
                'a.name_en',
                'a.type'
            )
            ->selectRaw('SUM(l.debit_minor) AS debit_minor')
            ->selectRaw('SUM(l.credit_minor) AS credit_minor')
            ->selectRaw(
                'SUM(CAST(l.debit_minor AS DECIMAL(30,0))) -
                 SUM(CAST(l.credit_minor AS DECIMAL(30,0)))
                 AS movement_minor'
            )
            ->groupBy(
                'e.currency',
                'a.code',
                'a.name_ar',
                'a.name_en',
                'a.type'
            )
            ->orderBy('e.currency')
            ->orderBy('a.code')
            ->get();

        return [
            'filters' => $filters,
            'accounts' => $accounts,
        ];
    }

    public function paymentHistory(array $input)
    {
        $filters = $this->filters($input);

        return $this->period(
            DB::table('marketplace_payment_attempts as p')
                ->join(
                    'marketplace_orders as o',
                    'o.id',
                    '=',
                    'p.marketplace_order_id'
                ),
            $filters,
            'p.created_at'
        )
            ->when(
                $filters['currency'] ?? null,
                fn ($q, $currency) => $q->where('p.currency', $currency)
            )
            ->orderByDesc('p.id')
            ->paginate(25, [
                'p.public_id',
                'o.public_id as order_public_id',
                'p.provider',
                'p.status',
                'p.amount_minor',
                'p.currency',
                'p.created_at',
                'p.captured_at',
            ]);
    }

    public function refundHistory(array $input)
    {
        $filters = $this->filters($input);

        return $this->period(
            DB::table('marketplace_returns as r')
                ->join(
                    'marketplace_order_lines as l',
                    'l.id',
                    '=',
                    'r.marketplace_order_line_id'
                )
                ->join(
                    'marketplace_orders as o',
                    'o.id',
                    '=',
                    'l.marketplace_order_id'
                )
                ->join(
                    'marketplace_payment_attempts as p',
                    'p.id',
                    '=',
                    'r.payment_attempt_id'
                )
                ->where('r.status', 'refunded'),
            $filters,
            'r.decided_at'
        )
            ->when(
                $filters['currency'] ?? null,
                fn ($q, $currency) => $q->where('r.currency', $currency)
            )
            ->orderByDesc('r.id')
            ->paginate(25, [
                'r.public_id',
                'o.public_id as order_public_id',
                'p.provider',
                'r.quantity',
                'r.refund_minor',
                'r.currency',
                'r.decided_at',
            ]);
    }

    public function sellerReport(array $input): array
    {
        $filters = $this->filters($input);

        $query = DB::table('marketplace_settlements as s')
            ->join(
                'marketplace_shipments as shipment',
                'shipment.id',
                '=',
                's.marketplace_shipment_id'
            )
            ->join(
                'partner_activities as pa',
                'pa.id',
                '=',
                'shipment.partner_activity_id'
            )
            ->join(
                'partners as p',
                'p.id',
                '=',
                'pa.partner_id'
            )
            ->join(
                'marketplace_payment_attempts as payment',
                'payment.id',
                '=',
                's.payment_attempt_id'
            );

        $rows = $this->period(
            $query,
            $filters,
            's.recorded_at'
        )
            ->when(
                $filters['currency'] ?? null,
                fn ($q, $currency) => $q->where('s.currency', $currency)
            )
            ->select(
                'pa.id as seller_activity_id',
                'p.organization_id',
                's.currency',
                's.currency_decimals',
                'payment.provider'
            )
            ->selectRaw('COUNT(*) AS settlement_count')
            ->selectRaw('SUM(s.gross_minor) AS gross_minor')
            ->selectRaw('SUM(s.refund_minor) AS refund_minor')
            ->selectRaw('SUM(s.commission_minor) AS commission_minor')
            ->selectRaw('SUM(s.net_minor) AS net_minor')
            ->groupBy(
                'pa.id',
                'p.organization_id',
                's.currency',
                's.currency_decimals',
                'payment.provider'
            )
            ->orderBy('pa.id')
            ->paginate(25);

        return [
            'items' => $rows->items(),
            'meta' => [
                'current_page' => $rows->currentPage(),
                'last_page' => $rows->lastPage(),
                'total' => $rows->total(),
            ],
        ];
    }
}