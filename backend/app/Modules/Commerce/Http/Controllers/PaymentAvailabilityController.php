<?php

namespace App\Modules\Commerce\Http\Controllers;

use App\Modules\Commerce\Payments\PaymentAvailabilityService;
use Illuminate\Http\JsonResponse;

final class PaymentAvailabilityController
{
    public function __invoke(
        PaymentAvailabilityService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->methods(),
        ])->header('Cache-Control', 'no-store');
    }
}