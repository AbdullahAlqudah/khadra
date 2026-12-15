<?php

namespace App\Modules\Commerce\Http\Controllers;

use App\Modules\Commerce\Payments\TransferIntegrityService;
use Illuminate\Http\JsonResponse;

final class TransferIntegrityController
{
    public function __invoke(
        TransferIntegrityService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->inspect(),
        ])->header('Cache-Control', 'private, no-store');
    }
}