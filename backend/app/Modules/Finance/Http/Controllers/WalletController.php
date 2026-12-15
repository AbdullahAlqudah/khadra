<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Finance\Wallet\WalletReadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class WalletController
{
    public function index(
        Request $request,
        WalletReadService $service
    ): JsonResponse {
        return response()->json([
            'data' => $service->accounts(
                (int) $request->user()->id
            ),
            'live_enabled' => false,
            'funding_enabled' => false,
            'withdrawals_enabled' => false,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function history(
        Request $request,
        string $wallet,
        WalletReadService $service
    ): JsonResponse {
        $request->validate([
            'page' => 'sometimes|integer|min:1|max:10000',
        ]);

        return response()->json(
            $service->history(
                (int) $request->user()->id,
                $wallet
            )
        )->header('Cache-Control', 'private, no-store');
    }
}