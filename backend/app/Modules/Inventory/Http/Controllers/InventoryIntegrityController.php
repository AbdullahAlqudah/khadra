<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Inventory\Services\InventoryIntegrityAudit;
use Illuminate\Http\JsonResponse;

final class InventoryIntegrityController
{
    public function __invoke(
        InventoryIntegrityAudit $audit
    ): JsonResponse {
        return response()->json([
            'data' => $audit->inspect(),
        ])->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
    }
}