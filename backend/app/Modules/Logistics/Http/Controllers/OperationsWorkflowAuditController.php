<?php

namespace App\Modules\Logistics\Http\Controllers;

use App\Modules\Logistics\Services\OperationsWorkflowAudit;
use Illuminate\Http\JsonResponse;

final class OperationsWorkflowAuditController
{
    public function __invoke(
        OperationsWorkflowAudit $audit
    ): JsonResponse {
        return response()->json([
            'data' => $audit->inspect(),
        ])->header('Cache-Control', 'private, no-store');
    }
}