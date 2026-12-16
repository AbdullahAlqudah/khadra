<?php

namespace App\Modules\Procurement\Http\Controllers;

use App\Modules\Procurement\Services\ProcurementPlanningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AdminProcurementPlanningController
{
    public function plan(
        Request $request,
        string $organization,
        ProcurementPlanningService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->plan(
                $this->organizationId($organization),
                $request->all()
            ),
        ]);
    }

    public function createDraft(
        Request $request,
        string $organization,
        ProcurementPlanningService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->createDraft(
                $this->organizationId($organization),
                (int) $request->user()->id,
                $request->all()
            ),
        ], 201);
    }

    public function performance(
        Request $request,
        string $organization,
        ProcurementPlanningService $service
    ): JsonResponse {
        $data = $request->validate([
            'days' => ['sometimes', 'integer', 'in:30,90,365'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
        ]);

        return response()->json([
            'data' => $service->performance(
                $this->organizationId($organization),
                (int) ($data['days'] ?? 90),
                (int) ($data['page'] ?? 1)
            ),
        ]);
    }

    public function policies(
        Request $request,
        string $organization,
        \App\Modules\Procurement\Services\ProcurementReorderPolicyService $service
    ): JsonResponse {
        $data = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
        ]);

        return response()->json([
            'data' => $service->index(
                $this->organizationId($organization),
                (int) ($data['page'] ?? 1)
            ),
        ]);
    }

    public function savePolicy(
        Request $request,
        string $organization,
        \App\Modules\Procurement\Services\ProcurementReorderPolicyService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->save(
                $this->organizationId($organization),
                (int) $request->user()->id,
                $request->all()
            ),
        ]);
    }

    private function organizationId(string $publicId): int
    {
        $organization = DB::table('organizations')
            ->where('public_id', $publicId)
            ->whereNull('deleted_at')
            ->first(['id']);

        abort_unless($organization, 404);

        return (int) $organization->id;
    }
}
