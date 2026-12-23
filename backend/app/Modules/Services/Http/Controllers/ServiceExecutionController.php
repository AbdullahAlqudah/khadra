<?php

namespace App\Modules\Services\Http\Controllers;

use App\Modules\Services\Services\ServiceExecutionService;
use App\Modules\Projects\Services\ProjectMaterialReadinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ServiceExecutionController
{
    public function create(
        Request $request,
        string $record,
        ServiceExecutionService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->create(
                $record,
                (int) $request->user()->id,
                $request->all()
            ),
        ], 201);
    }

    public function report(
        Request $request,
        string $record,
        ServiceExecutionService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->report(
                $record,
                (int) $request->user()->id,
                $request->all()
            ),
        ], 201);
    }

    public function decide(
        Request $request,
        string $record,
        string $report,
        ServiceExecutionService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->decide(
                $record,
                $report,
                (int) $request->user()->id,
                $request->all()
            ),
        ]);
    }

    public function materials(
        Request $request,
        string $project,
        ProjectMaterialReadinessService $service
    ): JsonResponse {
        $data = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1', 'max:10000'],
        ]);

        return response()->json([
            'data' => $service->inspect(
                $project,
                (int) ($data['page'] ?? 1)
            ),
        ])->header('Cache-Control', 'private, no-store');
    }
}