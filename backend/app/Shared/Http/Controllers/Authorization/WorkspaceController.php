<?php

namespace App\Shared\Http\Controllers\Authorization;

use App\Shared\Http\Responses\ApiResponse;
use App\Shared\Services\Authorization\WorkspaceDiscoveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkspaceController
{
    public function __construct(
        private readonly WorkspaceDiscoveryService $workspaces
    ) {}

    public function index(
        Request $request
    ): JsonResponse {
        return ApiResponse::success(
            $this->workspaces->discover(
                $request->user()
            )
        );
    }

    public function show(
        Request $request,
        string $key
    ): JsonResponse {
        $result = $this->workspaces->discover(
            $request->user()
        );

        $workspace = collect($result['workspaces'])
            ->firstWhere('key', $key);

        abort_unless($workspace, 404);

        return ApiResponse::success($workspace);
    }
}