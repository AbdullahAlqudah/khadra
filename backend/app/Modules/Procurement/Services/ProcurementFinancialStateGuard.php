<?php

namespace App\Modules\Procurement\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ProcurementFinancialStateGuard
{
    public static function assertScope(object $payable): void
    {
        $order = DB::table('purchase_orders')
            ->where('id', $payable->purchase_order_id)
            ->where('organization_id', $payable->organization_id)
            ->where('supplier_profile_id', $payable->supplier_profile_id)
            ->where('currency_id', $payable->currency_id)
            ->first();

        if (!$order || !in_array($order->status, [
            'partially_received',
            'received',
        ], true)) {
            self::reject(
                'Payable does not match an eligible purchase order.'
            );
        }
    }

    public static function assertBalance(object $payable): void
    {
        $accepted = (int) $payable->accepted_amount_minor;
        $paid = (int) $payable->paid_amount_minor;
        $outstanding = (int) $payable->outstanding_amount_minor;

        if (
            $accepted < 0
            || $paid < 0
            || $paid > $accepted
            || $outstanding !== $accepted - $paid
        ) {
            self::reject(
                'Payable balance requires reconciliation.'
            );
        }

        if (
            $payable->status !==
                ProcurementFinancialRules::status($accepted, $paid)
        ) {
            self::reject(
                'Payable status requires reconciliation.'
            );
        }

        $records = DB::table('procurement_payment_records')
            ->where('procurement_payable_id', $payable->id)
            ->whereIn('status', ['confirmed', 'pending_review'])
            ->lockForUpdate()
            ->get(['status', 'amount_minor']);

        $confirmed = (int) $records
            ->where('status', 'confirmed')
            ->sum('amount_minor');

        $pending = (int) $records
            ->where('status', 'pending_review')
            ->sum('amount_minor');

        if (
            $confirmed !== $paid
            || $pending < 0
            || $pending > $outstanding
        ) {
            self::reject(
                'Payment records require reconciliation.'
            );
        }
    }

    private static function reject(string $message): never
    {
        throw ValidationException::withMessages([
            'procurement_payment' => $message,
        ]);
    }
}