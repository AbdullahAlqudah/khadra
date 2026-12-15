<?php

namespace App\Modules\Commerce\Http\Controllers;

use App\Modules\Commerce\Services\CommerceFinancialMonitor;
use Illuminate\Http\JsonResponse;

final class CommerceFinancialMonitorController
{
    public function __invoke(
        CommerceFinancialMonitor $monitor
    ): JsonResponse {
        return response()->json([
            'data' => $monitor->inspect(),
        ])->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
    }
}