<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Finance\Services\FinancialControlService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class FinancialControlController
{
    public function procurement(
        Request $request,
        FinancialControlService $service
    ): JsonResponse {
        $data = $request->validate([
            'organization' => ['nullable', 'ulid'],
            'currency' => ['nullable', 'regex:/^[A-Z]{3}$/'],
            'filter' => ['sometimes', 'in:all,open,pending,exceptions'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:10000'],
        ]);

        return response()->json([
            'data' => $service->procurement(
                $data['organization'] ?? null,
                $data['currency'] ?? null,
                $data['filter'] ?? 'all',
                (int) ($data['page'] ?? 1)
            ),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function marketplace(
        FinancialControlService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->marketplace(),
        ])->header('Cache-Control', 'private, no-store');
    }
}