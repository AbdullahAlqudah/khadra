<?php

namespace App\Modules\Procurement\Http\Controllers;

use App\Modules\Procurement\Services\ProcurementQualityClaimService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AdminProcurementQualityClaimController
{
    private function organization(string $publicId): int
    {
        $organization = DB::table('organizations')
            ->where('public_id', $publicId)
            ->whereNull('deleted_at')->first(['id']);

        abort_unless($organization, 404);

        return (int) $organization->id;
    }

    public function index(
        Request $request,
        string $organization,
        ProcurementQualityClaimService $service
    ) {
        $data = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'status' => ['sometimes', 'in:all,unclaimed,open,acknowledged,disputed,closed'],
        ]);

        return response()->json([
            'data' => $service->queue(
                $this->organization($organization),
                (int) $request->user()->id,
                $data['status'] ?? 'all',
                (int) ($data['page'] ?? 1)
            ),
        ]);
    }

    public function store(
        Request $request,
        string $organization,
        ProcurementQualityClaimService $service
    ) {
        return response()->json([
            'data' => $service->open(
                $this->organization($organization),
                (int) $request->user()->id,
                $request->all()
            ),
        ], 201);
    }

    public function close(
        Request $request,
        string $organization,
        string $claim,
        ProcurementQualityClaimService $service
    ) {
        return response()->json([
            'data' => $service->close(
                $this->organization($organization),
                (int) $request->user()->id,
                $claim,
                $request->all()
            ),
        ]);
    }
}
