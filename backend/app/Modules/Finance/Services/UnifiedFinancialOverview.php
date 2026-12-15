<?php

namespace App\Modules\Finance\Services;

use Illuminate\Support\Facades\DB;

class UnifiedFinancialOverview
{
    public function overview(): array
    {
        return [
            'marketplace_payments' => DB::table('marketplace_payment_attempts')
                ->select('currency', 'status')
                ->selectRaw('COUNT(*) as record_count')
                ->selectRaw('SUM(amount_minor) as amount_minor')
                ->groupBy('currency', 'status')
                ->get(),

            'subscriptions' => DB::table('user_subscriptions')
                ->select('currency', 'currency_decimals', 'status')
                ->selectRaw('COUNT(*) as record_count')
                ->selectRaw('SUM(price_minor) as amount_minor')
                ->groupBy('currency', 'currency_decimals', 'status')
                ->get(),

            'rentals' => DB::table('equipment_rentals')
                ->select('currency', 'currency_decimals', 'status')
                ->selectRaw('COUNT(*) as record_count')
                ->selectRaw('SUM(total_minor) as amount_minor')
                ->groupBy('currency', 'currency_decimals', 'status')
                ->get(),

            'service_quotes' => DB::table('agricultural_service_quotes')
                ->select('currency_code as currency', 'status')
                ->selectRaw('COUNT(*) as record_count')
                ->selectRaw('SUM(amount) as amount')
                ->groupBy('currency_code', 'status')
                ->get(),

            'invoices' => DB::table('marketplace_invoices')
                ->select('currency', 'currency_decimals')
                ->selectRaw('COUNT(*) as record_count')
                ->selectRaw('SUM(total_minor) as amount_minor')
                ->groupBy('currency', 'currency_decimals')
                ->get(),

            'currencies' => DB::table('currencies')
                ->get(['code', 'decimal_places']),

            'payment_capabilities' => [
                'subscriptions' => false,
                'rentals' => false,
                'service_quotes' => false,
            ],
        ];
    }
}