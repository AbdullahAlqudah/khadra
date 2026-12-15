<?php

namespace App\Modules\Commerce\Payments;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class OrderPaymentStateService
{
    public function __construct(
        private readonly OrderPaymentStatePolicy $policy,
        private readonly PaymentGatewayRegistry $registry
    ) {}

    public function inspect(
        int $customerId,
        string $publicId
    ): array {
        return DB::transaction(function () use (
            $customerId,
            $publicId
        ) {
            $order = DB::table('marketplace_orders')
                ->where('customer_id', $customerId)
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->first();

            abort_unless($order, 404);

            $attempts = DB::table('marketplace_payment_attempts')
                ->where('marketplace_order_id', $order->id)
                ->whereIn('status', ['pending', 'captured'])
                ->orderBy('id')
                ->get(['provider', 'status'])
                ->map(fn ($item) => (array) $item)
                ->all();

            $transfers = DB::table('payment_transfer_records')
                ->where('marketplace_order_id', $order->id)
                ->whereIn('status', [
                    'submitted',
                    'under_review',
                    'statement_matched',
                    'reconciled',
                ])
                ->orderBy('id')
                ->get(['status'])
                ->map(fn ($item) => (array) $item)
                ->all();

            $expired = true;

            if (!empty($order->expires_at)) {
                try {
                    $expired = CarbonImmutable::parse(
                        $order->expires_at,
                        'UTC'
                    )->lessThanOrEqualTo(now()->utc());
                } catch (\Exception) {
                    $expired = true;
                }
            }

            return [
                ...$this->policy->resolve(
                    $order->status,
                    $expired,
                    $this->registry->enabled('sandbox'),
                    $attempts,
                    $transfers
                ),
                'checked_at' => now()->toIso8601String(),
            ];
        }, 3);
    }
}