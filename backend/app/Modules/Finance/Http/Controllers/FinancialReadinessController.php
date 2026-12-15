<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Finance\Services\FinancialReadinessService;
use Illuminate\Http\JsonResponse;

final class FinancialReadinessController
{
    public function __invoke(
        FinancialReadinessService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->inspect(),
        ])->header('Cache-Control', 'private, no-store');
    }
}