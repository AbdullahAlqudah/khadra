<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

final class OperationsPaymentPolicy
{
    public function evaluate(
        string $resource,
        string $status,
        string $amount
    ): array {
        $valid = in_array(
            $resource,
            ['subscription', 'rental'],
            true
        ) && preg_match('/^[0-9]{1,20}$/D', $amount);

        $zero = $valid && trim($amount, '0') === '';

        $closed = in_array(
            $status,
            ['cancelled', 'expired', 'rejected', 'returned', 'completed'],
            true
        );

        $known = in_array(
            $status,
            ['pending', 'requested', 'confirmed', 'active'],
            true
        );

        $state = match (true) {
            !$valid => 'invalid_record',
            $closed => 'closed',
            !$known => 'verification_required',
            !$zero && $status === 'active' => 'verification_required',
            !$zero => 'verified_payment_unavailable',
            $status === 'active' => 'free_active',
            default => 'free_workflow',
        };

        return [
            'resource' => $resource,
            'state' => $state,
            'requires_payment' => $valid && !$zero,
            'payment_available' => false,
            'wallet_payment_available' => false,
            'verified_payment' => false,
            'available_methods' => [],
        ];
    }
}