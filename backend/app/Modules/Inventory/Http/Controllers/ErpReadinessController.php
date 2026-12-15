<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Inventory\Services\ErpReadinessService;
use Illuminate\Http\JsonResponse;

final class ErpReadinessController
{
    public function __invoke(
        ErpReadinessService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->inspect(),
        ])->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
    }
}