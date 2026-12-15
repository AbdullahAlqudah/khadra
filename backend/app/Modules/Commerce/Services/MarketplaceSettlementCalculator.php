<?php

namespace App\Modules\Commerce\Services;

use Illuminate\Validation\ValidationException;

final class MarketplaceSettlementCalculator
{
    public function calculate(
        int $gross,
        int $refund,
        int $commissionBps
    ): array {
        if ($gross < 1) {
            $this->reject('Settlement gross must be positive.');
        }

        if ($refund < 0 || $refund > $gross) {
            $this->reject('Refunds exceed the permitted settlement amount.');
        }

        if ($commissionBps < 0 || $commissionBps > 10000) {
            $this->reject('Invalid commission rate.');
        }

        $base = $gross - $refund;

        // Calculate using integer arithmetic without
        // multiplying the entire base by the rate.
        $whole = intdiv($base, 10000);
        $remainder = $base % 10000;

        $commission =
            ($whole * $commissionBps)
            + intdiv(($remainder * $commissionBps) + 5000, 10000);

        $net = $base - $commission;

        if (!(new CommerceIntegrityRules())->settlementBalanced(
            $gross,
            $commission,
            $refund,
            $net
        )) {
            $this->reject('Settlement amounts are inconsistent.');
        }

        return [
            'gross_minor' => $gross,
            'refund_minor' => $refund,
            'base_minor' => $base,
            'commission_bps' => $commissionBps,
            'commission_minor' => $commission,
            'net_minor' => $net,
        ];
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages([
            'settlement' => $message,
        ]);
    }
}