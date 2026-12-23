<?php

namespace App\Modules\Reporting\Http\Controllers;

use App\Modules\Reporting\Services\OperationalActivityReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class OperationalActivityController
{
    public function __invoke(Request $request, OperationalActivityReport $report): JsonResponse
    {
        return response()->json(['data' => $report->build($request->only(['from', 'to', 'scope']))])
            ->header('Cache-Control', 'private, no-store');
    }
}
