<?php

namespace App\Modules\Commerce\Services;

use Illuminate\Support\Facades\Log;

final class CommerceFinancialMonitor
{
    public function __construct(
        private readonly CommerceFinancialReconciliation $reconciliation
    ) {}

    public function inspect(): array
    {
        $report = $this->reconciliation->inspect();

        return [
            'status' => $report['healthy']
                ? 'healthy'
                : 'attention_required',

            'healthy' => $report['healthy'],

            'counts' => [
                'captured_payments' => $report['captured_payments'],
                'refunded_returns' => $report['refunded_returns'],
                'settlements' => $report['settlements'],
                'journal_entries' => $report['journal_entries'],
            ],

            'violation_count' => count($report['violations']),
            'violations' => $report['violations'],
            'checked_at' => $report['checked_at'],
        ];
    }

    public function monitor(): array
    {
        $report = $this->inspect();

        if (!$report['healthy']) {
            Log::warning('commerce.financial_integrity_violation', [
                'violations' => $report['violations'],
                'checked_at' => $report['checked_at'],
            ]);
        } else {
            Log::info('commerce.financial_integrity_passed', [
                'checked_at' => $report['checked_at'],
            ]);
        }

        return $report;
    }
}