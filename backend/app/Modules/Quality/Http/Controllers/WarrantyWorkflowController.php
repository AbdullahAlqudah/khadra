<?php

namespace App\Modules\Quality\Http\Controllers;

use App\Modules\Quality\Services\WarrantyCoverageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class WarrantyWorkflowController
{
    public function options(Request $request, WarrantyCoverageService $coverage): JsonResponse
    {
        $data = $request->validate(['order' => 'required|ulid']);
        return response()->json(['data' => $coverage->options($data['order'])])
            ->header('Cache-Control', 'private, no-store');
    }

    public function adminHistory(string $claim, WarrantyCoverageService $coverage): JsonResponse
    {
        return response()->json(['data' => $coverage->history($claim, null)])
            ->header('Cache-Control', 'private, no-store');
    }

    public function myHistory(Request $request, string $claim, WarrantyCoverageService $coverage): JsonResponse
    {
        return response()->json(['data' => $coverage->history($claim, (int) $request->user()->id)])
            ->header('Cache-Control', 'private, no-store');
    }
}
