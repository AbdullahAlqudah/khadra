<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Inventory\Services\ErpOperationsService;
use Illuminate\Http\JsonResponse;

final class ErpOperationsController
{
    public function __invoke(
        ErpOperationsService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->inspect(),
        ])->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
    }
}