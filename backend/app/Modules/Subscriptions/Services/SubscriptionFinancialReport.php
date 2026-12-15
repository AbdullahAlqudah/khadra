<?php

namespace App\Modules\Subscriptions\Services;

use Illuminate\Support\Facades\DB;

final class SubscriptionFinancialReport
{
    public function inspect(): array
    {
        return DB::transaction(function () {
            $now = now();

            $pending = DB::table('user_subscriptions')
                ->where('status', 'pending')
                ->where('price_minor', '>', 0)
                ->groupBy('currency', 'currency_decimals')
                ->select([
                    'currency',
                    'currency_decimals',
                ])
                ->selectRaw('COUNT(*) AS request_count')
                ->selectRaw('SUM(price_minor) AS requested_minor')
                ->orderBy('currency')
                ->get();

            $active = DB::table('user_subscriptions')
                ->where('status', 'active')
                ->where('starts_at', '<=', $now)
                ->where('ends_at', '>', $now)
                ->where('price_minor', 0)
                ->count();

            $paidActive = DB::table('user_subscriptions')
                ->where('status', 'active')
                ->where('price_minor', '>', 0)
                ->count();

            return [
                'pending_paid_requests' => $pending,
                'active_free_subscriptions' => $active,
                'paid_active_records_requiring_verification' => $paidActive,
                'verified_subscription_revenue_available' => false,
                'checked_at' => now('UTC')->toISOString(),
            ];
        }, 3);
    }
}