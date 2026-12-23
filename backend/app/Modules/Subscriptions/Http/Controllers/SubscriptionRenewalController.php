<?php

namespace App\Modules\Subscriptions\Http\Controllers;

use App\Modules\Subscriptions\Services\SubscriptionRenewalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SubscriptionRenewalController
{
    public function __invoke(
        Request $request,
        string $subscription,
        SubscriptionRenewalService $service
    ): JsonResponse {
        $data = $request->validate([
            'request_key' => ['required', 'uuid'],
            'plan_revision' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D'],
        ]);

        $record = $service->request(
            (int) $request->user()->id,
            $subscription,
            $data['request_key'],
            $data['plan_revision']
        );

        return response()->json([
            'data' => [
                'public_id' => $record->public_id,
                'status' => $record->status,
                'price_minor' => $record->price_minor,
                'currency' => $record->currency,
                'currency_decimals' => $record->currency_decimals,
                'billing_interval' => $record->billing_interval,
            ],
        ])->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
    }
}