<?php

namespace App\Modules\Commerce\Payments;

final class TransferOwnershipPolicy
{
    public function matches(
        object $order,
        object $transfer
    ): bool {
        return isset(
            $order->id,
            $order->customer_id,
            $transfer->marketplace_order_id,
            $transfer->customer_id,
            $transfer->customer_binding_verified_at
        )
            && (int) $order->id > 0
            && (int) $order->customer_id > 0
            && (int) $order->id
                === (int) $transfer->marketplace_order_id
            && (int) $order->customer_id
                === (int) $transfer->customer_id
            && !empty($transfer->customer_binding_verified_at);
    }

    public function independentReviewer(
        int $actorId,
        int $submitterId,
        int $previousReviewerId
    ): bool {
        return $actorId > 0
            && $submitterId > 0
            && $previousReviewerId > 0
            && $actorId !== $submitterId
            && $actorId !== $previousReviewerId
            && $submitterId !== $previousReviewerId;
    }
}