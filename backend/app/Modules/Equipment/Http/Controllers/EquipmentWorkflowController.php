<?php

namespace App\Modules\Equipment\Http\Controllers;

use App\Modules\Equipment\Services\EquipmentAvailabilityService;
use App\Modules\Equipment\Services\CustomerRentalService;
use App\Modules\Equipment\Services\RentalRules;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

final class EquipmentWorkflowController
{
    public function availability(
        Request $request,
        string $equipment,
        EquipmentAvailabilityService $service
    ): JsonResponse {
        $data = $request->validate([
            'starts_on' => 'required|date_format:Y-m-d|after_or_equal:today',
            'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on',
        ]);

        abort_if(
            RentalRules::days(
                $data['starts_on'],
                $data['ends_on']
            ) > 365,
            422,
            'Rental period is too long.'
        );

        return response()->json([
            'data' => $service->inspect(
                $equipment,
                $data['starts_on'],
                $data['ends_on']
            ),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function cancel(
        Request $request,
        string $rental,
        CustomerRentalService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->cancel(
                (int) $request->user()->id,
                $rental
            ),
        ])->header('Cache-Control', 'private, no-store');
    }
}