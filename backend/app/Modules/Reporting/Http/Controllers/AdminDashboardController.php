<?php

namespace App\Modules\Reporting\Http\Controllers;

use App\Modules\Reporting\Services\AdminDashboardService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminDashboardController
{
    public function __construct(
        private readonly AdminDashboardService $dashboard
    ) {}

    public function overview(Request $request): JsonResponse
    {
        abort_unless($request->user(), 401);

        return ApiResponse::success(
            $this->dashboard->overview($request->user()),
            'Dashboard statistics retrieved successfully.'
        );
    }
}