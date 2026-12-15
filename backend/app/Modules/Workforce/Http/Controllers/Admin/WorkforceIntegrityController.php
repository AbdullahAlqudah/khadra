<?php

namespace App\Modules\Workforce\Http\Controllers\Admin;

use App\Modules\Workforce\Services\WorkforceOperationalMonitor;
use Illuminate\Http\JsonResponse;

final class WorkforceIntegrityController
{
    public function __invoke(
        WorkforceOperationalMonitor $monitor
    ): JsonResponse {
        return response()->json([
            'data' => $monitor->inspect(),
        ])->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
    }
}