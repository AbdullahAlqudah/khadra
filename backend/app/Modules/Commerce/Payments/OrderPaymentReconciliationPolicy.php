<?php

namespace App\Modules\Commerce\Payments;

final class OrderPaymentReconciliationPolicy
{
    public function violations(
        object $order,
        object $transfer,
        string $currency,
        bool $hasCapturedPayment,
        bool $hasPendingPayment,
        \Carbon\CarbonInterface $now
    ): array {
        $violations = [];

        if ($order->status !== 'pending_payment') {
            $violations[] = 'order_not_payable';
        }

        try {
            if (
                empty($order->expires_at)
                || $now->greaterThanOrEqualTo(
                    \Carbon\CarbonImmutable::parse(
                        $order->expires_at,
                        'UTC'
                    )
                )
            ) {
                $violations[] = 'order_expired';
            }
        } catch (\Exception) {
            $violations[] = 'invalid_order_expiry';
        }

        if (!(new TransferOwnershipPolicy())->matches(
            $order,
            $transfer
        )) {
            $violations[] = 'ownership_mismatch';
        }

        if ($transfer->status !== 'statement_matched') {
            $violations[] = 'transfer_not_matched';
        }

        if (
            empty($transfer->reviewed_by)
            || empty($transfer->reviewed_at)
            || empty($transfer->statement_reference)
            || empty($transfer->statement_fingerprint)
            || (int) $transfer->reviewed_by
                === (int) $transfer->user_id
        ) {
            $violations[] = 'invalid_review';
        }

        if (!(new PaymentAmountPolicy())->matches(
            (int) $order->total_minor,
            $currency,
            (int) $transfer->amount_minor,
            $transfer->currency
        )) {
            $violations[] = 'amount_or_currency_mismatch';
        }

        if ($hasCapturedPayment) {
            $violations[] = 'payment_already_captured';
        }

        if ($hasPendingPayment) {
            $violations[] = 'another_payment_pending';
        }

        return array_values(array_unique($violations));
    }
}