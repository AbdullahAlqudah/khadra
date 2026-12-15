<?php

namespace App\Modules\Commerce\Payments;

use Illuminate\Support\Facades\DB;

final class ExternalPaymentMonitor
{
    public function inspect(): array
    {
        $groups = DB::table('external_payment_events')
            ->select('provider', 'live_mode', 'status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('provider', 'live_mode', 'status')
            ->orderBy('provider')
            ->orderBy('status')
            ->get();

        return [
            'events' => $groups,
            'awaiting_provider_verification' =>
                DB::table('external_payment_events')
                    ->where('status', 'received')
                    ->count(),

            'awaiting_order_reconciliation' =>
                DB::table('external_payment_events')
                    ->where('status', 'provider_verified')
                    ->count(),

            'stale_events' =>
                DB::table('external_payment_events')
                    ->whereIn('status', [
                        'received',
                        'provider_verified',
                    ])
                    ->where('received_at', '<', now()->subMinutes(30))
                    ->count(),

            'live_checkout_enabled' =>
                app(PaymentGatewayRegistry::class)->enabled('stripe'),

            'checked_at' => now()->toIso8601String(),
        ];
    }
}