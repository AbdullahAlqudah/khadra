<?php

namespace App\Modules\Commerce\Payments;

use Illuminate\Support\Facades\DB;

final class OrderPaymentReconciliationService
{
    public function inspect(string $publicId): array
    {
        return DB::transaction(function () use ($publicId) {

            $reference = DB::table('payment_transfer_records')
                ->where('public_id', $publicId)
                ->first();

            abort_unless($reference, 404);

            $order = DB::table('marketplace_orders')
                ->where('id', $reference->marketplace_order_id)
                ->lockForUpdate()
                ->first();

            abort_unless($order, 404);

            $transfer = DB::table('payment_transfer_records')
                ->where('id', $reference->id)
                ->lockForUpdate()
                ->first();

            abort_unless($transfer, 404);

            $currency = DB::table('currencies')
                ->where('id', $order->currency_id)
                ->value('code');

            $payments = DB::table('marketplace_payment_attempts')
                ->where('marketplace_order_id', $order->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $violations = (
                new OrderPaymentReconciliationPolicy()
            )->violations(
                $order,
                $transfer,
                (string) $currency,
                $payments->contains(
                    fn ($payment) => $payment->status === 'captured'
                ),
                $payments->contains(
                    fn ($payment) => $payment->status === 'pending'
                ),
                now()->utc()
            );

            if (!(new TransferOwnershipPolicy())->matches(
                $order,
                $transfer
            )) {
                $violations[] = 'verified_customer_binding_required';
            }

            $violations[] = 'independent_bank_evidence_required';
            $violations[] = 'financial_posting_disabled';

            return [
                'transfer_public_id' => $transfer->public_id,
                'order_public_id' => $order->public_id,
                'order_status' => $order->status,
                'transfer_status' => $transfer->status,
                'provider' => $transfer->provider,
                'amount_minor' => (string) $transfer->amount_minor,
                'currency' => $transfer->currency,
                'eligible_for_reconciliation' => $violations === [],
                'violations' => $violations,
                'financial_posting_enabled' => false,
                'checked_at' => now()->toIso8601String(),
            ];
        }, 3);
    }
}