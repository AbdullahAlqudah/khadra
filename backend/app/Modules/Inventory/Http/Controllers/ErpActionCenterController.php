<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Inventory\Services\ErpActionCenterService;
use App\Modules\Inventory\Services\StockExceptionService;
use App\Modules\Inventory\Services\BatchExpiryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ErpActionCenterController
{
    public function index(
        Request $request,
        ErpActionCenterService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->inspect(
                $request->user()->getAllPermissions()
                    ->contains('name', 'procurement.view')
                && $request->user()->getAllPermissions()
                    ->contains('name', 'organizations.view')
            ),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function stock(
        Request $request,
        StockExceptionService $service
    ): JsonResponse {
        $input = $request->validate([
            'type' => 'required|in:out_of_stock,fully_reserved_stock,invalid_stock_balances',
            'page' => 'sometimes|integer|min:1|max:10000',
        ]);

        return response()->json(
            $service->inspect($input['type'])
        )->header('Cache-Control', 'private, no-store');
    }

    public function batches(
        Request $request,
        BatchExpiryService $service
    ): JsonResponse {
        $input = $request->validate([
            'type' => 'required|in:expired,expiring',
            'page' => 'sometimes|integer|min:1|max:10000',
        ]);

        return response()->json(
            $service->inspect($input['type'])
        )->header('Cache-Control', 'private, no-store');
    }
}