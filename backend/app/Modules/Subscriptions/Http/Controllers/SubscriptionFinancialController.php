<?php

namespace App\Modules\Subscriptions\Http\Controllers;

use App\Modules\Subscriptions\Services\SubscriptionFinancialReport;
use Illuminate\Http\JsonResponse;

final class SubscriptionFinancialController
{
    public function __invoke(
        SubscriptionFinancialReport $report
    ): JsonResponse {
        return response()->json([
            'data' => $report->inspect(),
        ])->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
    }
}