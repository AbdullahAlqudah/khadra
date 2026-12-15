<?php

namespace App\Modules\Commerce\Http\Controllers;

use App\Modules\Commerce\Payments\OrderPaymentReconciliationService;
use Illuminate\Http\JsonResponse;

final class TransferReconciliationController
{
    public function __invoke(
        string $transfer,
        OrderPaymentReconciliationService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->inspect($transfer),
        ])->header('Cache-Control', 'no-store');
    }
}