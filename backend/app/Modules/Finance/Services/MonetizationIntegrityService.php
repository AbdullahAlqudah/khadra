<?php

namespace App\Modules\Finance\Services;

use Illuminate\Support\Facades\DB;

final class MonetizationIntegrityService
{
    public function inspect(): array
    {
        return DB::transaction(function (): array {
            $now = now();

            $policies = DB::table('partner_commission_policies');

            $invalidRates = (clone $policies)
                ->where(function ($q) {
                    $q->where('custom_commission_bps', '<', 0)
                        ->orWhere('custom_commission_bps', '>', 10000);
                })->count();

            $invalidFounding = (clone $policies)
                ->where(function ($q) {
                    $q->where(function ($q) {
                        $q->whereNull('founding_started_at')
                            ->whereNotNull('founding_expires_at');
                    })->orWhere(function ($q) {
                        $q->whereNotNull('founding_started_at')
                            ->whereNull('founding_expires_at');
                    })->orWhereRaw(
                        'founding_expires_at <= founding_started_at'
                    )->orWhereRaw(
                        'founding_revoked_at < founding_started_at'
                    )->orWhere(function ($q) {
                        $q->whereNotNull('founding_revoked_at')
                            ->whereNull('founding_started_at');
                    })->orWhereRaw(
                        'TIMESTAMPDIFF(SECOND, founding_started_at, founding_expires_at) <> ?',
                        [90 * 86400]
                    );
                })->count();

            $subscriptions = DB::table('user_subscriptions');

            $invalidPeriods = (clone $subscriptions)
                ->where('status', 'active')
                ->where(function ($q) {
                    $q->whereNull('starts_at')
                        ->orWhereNull('ends_at')
                        ->orWhereColumn('ends_at', '<=', 'starts_at');
                })->count();

            $active = (clone $subscriptions)
                ->where('status', 'active')
                ->where('starts_at', '<=', $now)
                ->where('ends_at', '>', $now);

            $duplicates = (clone $active)
                ->select('user_id')
                ->groupBy('user_id')
                ->havingRaw('COUNT(*) > 1');

            $duplicateUsers = DB::query()
                ->fromSub($duplicates, 'duplicates')
                ->count();

            $violations = [];

            foreach ([
                'invalid_commission_rates' => $invalidRates,
                'invalid_founding_periods' => $invalidFounding,
                'invalid_subscription_periods' => $invalidPeriods,
                'duplicate_active_subscriptions' => $duplicateUsers,
            ] as $type => $count) {
                if ($count > 0) {
                    $violations[] = [
                        'type' => $type,
                        'count' => $count,
                    ];
                }
            }

            return [
                'healthy' => $violations === [],
                'violations' => $violations,
                'metrics' => [
                    'commission_policies' => (clone $policies)->count(),

                    'active_founding_windows' => (clone $policies)
                        ->where('founding_started_at', '<=', $now)
                        ->where('founding_expires_at', '>', $now)
                        ->whereNull('founding_revoked_at')
                        ->count(),

                    'active_plans' => DB::table('subscription_plans')
                        ->where('is_active', true)
                        ->count(),

                    'active_subscriptions' => (clone $active)->count(),

                    'pending_subscriptions' => (clone $subscriptions)
                        ->where('status', 'pending')
                        ->count(),

                    'elapsed_active_records' => (clone $subscriptions)
                        ->where('status', 'active')
                        ->where('ends_at', '<=', $now)
                        ->count(),
                ],
                'checked_at' => now('UTC')->toISOString(),
            ];
        }, 3);
    }
}