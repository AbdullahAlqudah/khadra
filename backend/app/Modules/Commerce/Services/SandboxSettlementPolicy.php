<?php

namespace App\Modules\Commerce\Services;

use Carbon\CarbonInterface;

class SandboxSettlementPolicy
{
    public function __construct(private readonly SandboxPaymentGateway $gateway) {}

    public function receiptSnapshot(CarbonInterface $received, ?int $activityId = null): array
    {
        $rate = filter_var(config('marketplace.sandbox_settlement.commission_bps'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => 10000],
        ]);
        $days = filter_var(config('marketplace.sandbox_settlement.return_days'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 365],
        ]);

        return $this->gateway->enabled() && $rate !== false && $days !== false ? [
            'commission_bps' => $activityId === null
                ? $rate
                : app(\App\Modules\Finance\Services\PartnerCommissionService::class)
                    ->resolveRate($activityId, $received, $rate),
            'return_deadline' => $received->copy()->utc()->addDays($days),
        ] : [];
    }
}
