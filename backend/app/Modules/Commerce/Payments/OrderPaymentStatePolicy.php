<?php

namespace App\Modules\Commerce\Payments;

final class OrderPaymentStatePolicy
{
    public function resolve(
        string $orderStatus,
        bool $expired,
        bool $sandboxEnabled,
        array $attempts,
        array $transfers
    ): array {
        $captured = array_values(array_filter(
            $attempts,
            fn ($item) => $item['status'] === 'captured'
        ));

        $pending = array_values(array_filter(
            $attempts,
            fn ($item) => $item['status'] === 'pending'
        ));

        $activeTransfers = array_values(array_filter(
            $transfers,
            fn ($item) => in_array(
                $item['status'],
                [
                    'submitted',
                    'under_review',
                    'statement_matched',
                    'reconciled',
                ],
                true
            )
        ));

        $conflict = count($captured) > 1
            || count($pending) > 1
            || count($activeTransfers) > 1
            || ($captured !== [] && $pending !== [])
            || ($activeTransfers !== []
                && ($pending !== [] || $captured !== []));

        $state = 'unavailable';

        if ($conflict) {
            $state = 'payment_conflict';
        } elseif ($orderStatus === 'paid') {
            $state = count($captured) === 1
                ? ($captured[0]['provider'] === 'sandbox'
                    ? 'sandbox_paid'
                    : 'verification_required')
                : 'verification_required';
        } elseif ($captured !== []) {
            $state = 'verification_required';
        } elseif ($activeTransfers !== []) {
            $state = 'transfer_review_required';
        } elseif ($orderStatus !== 'pending_payment') {
            $state = 'order_closed';
        } elseif ($expired) {
            $state = 'reservation_expired';
        } elseif ($pending !== []) {
            $state = $pending[0]['provider'] === 'sandbox'
                && $sandboxEnabled
                ? 'sandbox_pending'
                : 'verification_required';
        } elseif ($sandboxEnabled) {
            $state = 'sandbox_available';
        }

        return [
            'state' => $state,
            'sandbox_available' => in_array(
                $state,
                ['sandbox_available', 'sandbox_pending'],
                true
            ),
            'live_payment_available' => false,
            'verified_real_payment' => false,
            'requires_review' => in_array(
                $state,
                [
                    'payment_conflict',
                    'verification_required',
                    'transfer_review_required',
                ],
                true
            ),
        ];
    }
}