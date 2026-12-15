<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Finance\Wallet\WalletIntegrityService;
use Illuminate\Http\JsonResponse;

final class WalletIntegrityController
{
    public function __invoke(
        WalletIntegrityService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->inspect(),
        ])->header('Cache-Control', 'private, no-store');
    }
}