<?php

namespace App\Modules\Subscriptions\Http\Controllers;

use App\Modules\Subscriptions\Services\SubscriptionEntitlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SubscriptionEntitlementController
{
    public function __invoke(
        Request $request,
        SubscriptionEntitlementService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->inspect(
                (int) $request->user()->id
            ),
        ])->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
    }
}