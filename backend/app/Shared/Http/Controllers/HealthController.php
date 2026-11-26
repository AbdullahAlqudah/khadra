<?php

namespace App\Shared\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::select('SELECT 1');

            return response()->json([
                'success' => true,
                'message' => 'KHADRA API is operational.',
                'data' => [
                    'application' => config('app.name'),
                    'api_version' => 'v1',
                    'status' => 'operational',
                    'database' => 'connected',
                ],
            ]);

        } catch (Throwable $exception) {

            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Service temporarily unavailable.',
                'data' => [
                    'status' => 'degraded',
                    'database' => 'unavailable',
                ],
            ], 503);
        }
    }
}