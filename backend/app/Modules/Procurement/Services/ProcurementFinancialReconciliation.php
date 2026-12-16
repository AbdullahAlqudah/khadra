<?php

namespace App\Modules\Procurement\Services;

use Illuminate\Support\Facades\DB;

final class ProcurementFinancialReconciliation
{
    public function audit(int $organization): array
    {
        $issues = [];

        $payables = DB::table('procurement_payables')
            ->where('organization_id', $organization)
            ->orderBy('id')
            ->cursor();

        $checked = 0;

        foreach ($payables as $payable) {
            $checked++;

            $accepted = (int) $payable->accepted_amount_minor;
            $paid = (int) $payable->paid_amount_minor;
            $outstanding = (int) $payable->outstanding_amount_minor;

            $confirmed = (int) DB::table(
                'procurement_payment_records'
            )
                ->where('procurement_payable_id', $payable->id)
                ->where('status', 'confirmed')
                ->sum('amount_minor');

            $pending = (int) DB::table('procurement_payment_records')
                ->where('procurement_payable_id', $payable->id)
                ->where('status', 'pending_review')
                ->sum('amount_minor');

            if ($pending > $outstanding) {
                $issues[] = [
                    'payable' => $payable->public_id,
                    'code' => 'pending_balance_exceeded',
                ];
            }

            $invalidConfirmed = DB::table('procurement_payment_records')
                ->where('procurement_payable_id', $payable->id)
                ->where('status', 'confirmed')
                ->where(function ($query) {
                    $query->where('payment_channel', '!=', 'direct')
                        ->orWhereNull('external_reference')
                        ->orWhereRaw("TRIM(external_reference) = ''");
                })
                ->exists();

            if ($invalidConfirmed) {
                $issues[] = [
                    'payable' => $payable->public_id,
                    'code' => 'invalid_external_confirmation',
                ];
            }

            if ($paid > $accepted) {
                $issues[] = [
                    'payable' => $payable->public_id,
                    'code' => 'overpayment',
                ];
            }

            if ($outstanding !== $accepted - $paid) {
                $issues[] = [
                    'payable' => $payable->public_id,
                    'code' => 'outstanding_mismatch',
                ];
            }

            if ($confirmed !== $paid) {
                $issues[] = [
                    'payable' => $payable->public_id,
                    'code' => 'payment_total_mismatch',
                ];
            }

            if ($paid <= $accepted
                && $payable->status !==
                    ProcurementFinancialRules::status($accepted, $paid)) {
                $issues[] = [
                    'payable' => $payable->public_id,
                    'code' => 'status_mismatch',
                ];
            }
        }

        return [
            'organization_id' => $organization,
            'checked' => $checked,
            'healthy' => count($issues) === 0,
            'issues' => $issues,
            'financial_posting_enabled' => false,
        ];
    }
}