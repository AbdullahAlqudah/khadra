<?php

namespace App\Modules\Commerce\Http\Controllers;

use App\Modules\Commerce\Payments\ExternalPaymentMonitor;
use Illuminate\Http\JsonResponse;

final class ExternalPaymentMonitorController
{
    public function __invoke(
        ExternalPaymentMonitor $monitor
    ): JsonResponse {
        return response()->json([
            'data' => $monitor->inspect(),
        ])->header('Cache-Control', 'no-store');
    }
}