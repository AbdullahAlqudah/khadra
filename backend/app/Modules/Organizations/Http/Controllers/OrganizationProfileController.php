<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\OrganizationProfileService;
use App\Modules\Organizations\Http\Requests\UpdateOrganizationRequest;
use App\Modules\Organizations\Http\Resources\OrganizationResource;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class OrganizationProfileController
{
    public function __construct(
        private readonly OrganizationProfileService $profiles
    ) {}

    public function update(
        UpdateOrganizationRequest $request,
        string $publicId
    ): JsonResponse {
        $organization = Organization::query()
            ->where('public_id', $publicId)
            ->firstOrFail();

        $organization = $this->profiles->update(
            $request,
            $request->user(),
            $organization,
            $request->validated()
        );

        return ApiResponse::success(
            new OrganizationResource($organization),
            'Organization profile updated successfully.'
        );
    }
}