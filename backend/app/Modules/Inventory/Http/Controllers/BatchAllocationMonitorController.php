<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Inventory\Services\BatchAllocationMonitor;
use Illuminate\Http\JsonResponse;

final class BatchAllocationMonitorController
{
    public function __invoke(
        BatchAllocationMonitor $monitor
    ): JsonResponse {
        return response()->json([
            'data' => $monitor->inspect(),
        ])->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
    }
}