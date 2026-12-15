<?php

namespace App\Modules\Subscriptions\Services;

use App\Modules\Finance\Services\OperationsPaymentPolicy;
use Illuminate\Support\Facades\DB;

final class SubscriptionPaymentReadinessService
{
    public function inspect(
        int $userId,
        string $publicId
    ): array {
        $subscription = DB::table('user_subscriptions')
            ->where('user_id', $userId)
            ->where('public_id', $publicId)
            ->first();

        abort_unless($subscription, 404);

        $price = (string) $subscription->price_minor;

        $payment = app(OperationsPaymentPolicy::class)
            ->evaluate(
                'subscription',
                $subscription->status,
                $price
            );

        $reason = match (true) {
            $subscription->status !== 'pending' =>
                'subscription_not_pending',
            trim($price, '0') === '' =>
                'free_activation_required',
            default =>
                'verified_payment_unavailable',
        };

        return [
            ...$payment,
            'public_id' => $subscription->public_id,
            'status' => $subscription->status,
            'price_minor' => $price,
            'currency' => $subscription->currency,
            'decimal_places' =>
                (int) $subscription->currency_decimals,
            'billing_interval' =>
                $subscription->billing_interval,
            'reason' => $reason,
        ];
    }
}