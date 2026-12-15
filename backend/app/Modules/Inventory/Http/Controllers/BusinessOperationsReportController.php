<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Inventory\Services\BusinessOperationsReport;
use Illuminate\Http\JsonResponse;

final class BusinessOperationsReportController
{
    public function __invoke(
        BusinessOperationsReport $report
    ): JsonResponse {
        return response()->json([
            'data' => $report->inspect(),
        ])->header('Cache-Control', 'private, no-store');
    }
}