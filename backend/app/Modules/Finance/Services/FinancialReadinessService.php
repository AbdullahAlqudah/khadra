<?php

namespace App\Modules\Finance\Services;

use App\Modules\Commerce\Payments\PaymentGatewayRegistry;
use App\Modules\Commerce\Payments\TransferIntegrityService;
use App\Modules\Finance\Wallet\WalletIntegrityService;
use Illuminate\Support\Facades\DB;

final class FinancialReadinessService
{
    public function inspect(): array
    {
        return DB::transaction(function (): array {
            $wallet = app(WalletIntegrityService::class)->inspect();

            $transfers = app(
                TransferIntegrityService::class
            )->inspect();

            $subscriptions = DB::table('user_subscriptions');

            $paidPending = (clone $subscriptions)
                ->where('price_minor', '>', 0)
                ->where('status', 'pending')
                ->count();

            $paidActive = (clone $subscriptions)
                ->where('price_minor', '>', 0)
                ->where('status', 'active')
                ->count();

            $freeActive = (clone $subscriptions)
                ->where('price_minor', 0)
                ->where('status', 'active')
                ->where('starts_at', '<=', now())
                ->where('ends_at', '>', now())
                ->count();

            $invalidPeriods = (clone $subscriptions)
                ->where('status', 'active')
                ->where(function ($query) {
                    $query->whereNull('starts_at')
                        ->orWhereNull('ends_at')
                        ->orWhereColumn(
                            'ends_at',
                            '<=',
                            'starts_at'
                        );
                })
                ->count();

            $multipleActive = DB::query()
                ->fromSub(
                    (clone $subscriptions)
                        ->select('user_id')
                        ->where('status', 'active')
                        ->where('starts_at', '<=', now())
                        ->where('ends_at', '>', now())
                        ->groupBy('user_id')
                        ->havingRaw('COUNT(*) > 1'),
                    'duplicate_subscriptions'
                )
                ->count();

            $paidAmounts = (clone $subscriptions)
                ->where('price_minor', '>', 0)
                ->where('status', 'pending')
                ->groupBy('currency', 'currency_decimals')
                ->selectRaw(
                    'currency, currency_decimals,
                    COUNT(*) as subscriptions,
                    SUM(price_minor) as amount_minor'
                )
                ->get()
                ->map(fn ($row) => [
                    'currency' => $row->currency,
                    'decimal_places' =>
                        (int) $row->currency_decimals,
                    'subscriptions' =>
                        (int) $row->subscriptions,
                    'amount_minor' =>
                        (string) $row->amount_minor,
                ])
                ->all();

            $registry = app(PaymentGatewayRegistry::class);

            $providers = [];

            foreach ([
                'sandbox',
                'stripe',
                'cliq',
                'orange_money',
                'bank_transfer',
                'wallet',
            ] as $provider) {
                $providers[] = [
                    'provider' => $provider,
                    'enabled' => $registry->enabled($provider),
                    'simulation' => $provider === 'sandbox',
                ];
            }

            $violations = [
                'wallet_integrity' =>
                    array_sum($wallet['violations']),

                'transfer_integrity' =>
                    array_sum($transfers['violations']),

                'invalid_subscription_periods' =>
                    $invalidPeriods,

                'duplicate_active_subscriptions' =>
                    $multipleActive,

                'paid_subscriptions_requiring_verification' =>
                    $paidActive,
            ];

            return [
                'healthy' => array_sum($violations) === 0,
                'violations' => $violations,

                'wallet' => [
                    'accounts' => $wallet['accounts'],
                    'transactions' => $wallet['transactions'],
                    'healthy' => $wallet['healthy'],
                    'live_enabled' => false,
                ],

                'subscriptions' => [
                    'pending_paid' => $paidPending,
                    'active_paid_unverified' => $paidActive,
                    'active_free' => $freeActive,
                    'pending_amounts' => $paidAmounts,
                    'paid_activation_enabled' => false,
                ],

                'providers' => $providers,

                'live_financial_posting_enabled' => false,
                'production_ready' => false,
                'checked_at' => now()->toISOString(),
            ];
        });
    }
}