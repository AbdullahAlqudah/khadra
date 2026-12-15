<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Finance\Services\MonetizationIntegrityService;
use Illuminate\Http\JsonResponse;

final class MonetizationIntegrityController
{
    public function __invoke(
        MonetizationIntegrityService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->inspect(),
        ])->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
    }
}