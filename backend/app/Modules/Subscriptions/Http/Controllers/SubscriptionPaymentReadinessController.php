<?php

namespace App\Modules\Subscriptions\Http\Controllers;

use App\Modules\Subscriptions\Services\SubscriptionPaymentReadinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SubscriptionPaymentReadinessController
{
    public function __invoke(
        Request $request,
        string $subscription,
        SubscriptionPaymentReadinessService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->inspect(
                (int) $request->user()->id,
                $subscription
            ),
        ])->header('Cache-Control', 'private, no-store');
    }
}