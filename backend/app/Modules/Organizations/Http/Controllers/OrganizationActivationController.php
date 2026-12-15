<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Services\OrganizationActivationService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationActivationController
{
    public function __construct(
        private readonly OrganizationActivationService $activation
    ) {}

    public function activate(
        Request $request,
        string $publicId
    ): JsonResponse {
        return ApiResponse::success(
            $this->activation->activate(
                $request,
                $request->user(),
                $publicId
            ),
            'Organization activated successfully.'
        );
    }
}