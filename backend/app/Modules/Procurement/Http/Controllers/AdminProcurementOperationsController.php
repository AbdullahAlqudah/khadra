<?php

namespace App\Modules\Procurement\Http\Controllers;

use App\Modules\Procurement\Services\ProcurementOperationsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class AdminProcurementOperationsController
{
    public function overview(
        Request $request,
        string $organization,
        ProcurementOperationsService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->overview(
                $this->organizationId($organization),
                $this->canReview($request)
            ),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function queue(
        Request $request,
        string $organization,
        ProcurementOperationsService $service
    ): JsonResponse {
        $data = $request->validate([
            'type' => ['required', Rule::in(
                ProcurementOperationsService::TYPES
            )],
            'page' => ['sometimes', 'integer', 'min:1', 'max:10000'],
        ]);

        return response()->json([
            'data' => $service->queue(
                $this->organizationId($organization),
                $data['type'],
                (int) ($data['page'] ?? 1),
                $this->canReview($request)
            ),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function policies(
        Request $request,
        string $organization,
        ProcurementOperationsService $service
    ): JsonResponse {
        $data = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1', 'max:10000'],
        ]);

        return response()->json([
            'data' => $service->policyPlans(
                $this->organizationId($organization),
                (int) ($data['page'] ?? 1)
            ),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function organizationId(string $publicId): int
    {
        $id = DB::table('organizations')
            ->where('public_id', $publicId)
            ->whereNull('deleted_at')
            ->value('id');

        abort_unless($id, 404);

        return (int) $id;
    }

    private function canReview(Request $request): bool
    {
        return $request->user()->getAllPermissions()
            ->contains('name', 'procurement.approve');
    }
}