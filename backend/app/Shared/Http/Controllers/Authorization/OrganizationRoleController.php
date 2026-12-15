<?php

namespace App\Shared\Http\Controllers\Authorization;

use App\Shared\Http\Responses\ApiResponse;
use App\Shared\Services\Authorization\OrganizationRoleManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrganizationRoleController
{
    public function __construct(
        private readonly OrganizationRoleManagementService $roles
    ) {}

    public function available(): JsonResponse
    {
        return ApiResponse::success(
            $this->roles->availableRoles()
        );
    }

    public function index(
        string $organizationPublicId
    ): JsonResponse {
        return ApiResponse::success(
            $this->roles->index(
                $organizationPublicId
            )
        );
    }

    public function grant(
        Request $request,
        string $organizationPublicId
    ): JsonResponse {
        $data = $request->validate([
            'user_public_id' => [
                'required',
                'ulid',
            ],

            'role' => [
                'required',
                Rule::in(
                    $this->roles->availableRoles()
                ),
            ],

            'expires_at' => [
                'nullable',
                'date',
                'after:now',
            ],

            'user_id' => ['prohibited'],
            'role_id' => ['prohibited'],
            'resource_id' => ['prohibited'],
            'scope_type' => ['prohibited'],
            'granted_by_user_id' => ['prohibited'],
            'is_active' => ['prohibited'],
        ]);

        return ApiResponse::success(
            $this->roles->grant(
                $request,
                $request->user(),
                $organizationPublicId,
                $data
            ),
            'Organization role granted successfully.'
        );
    }

    public function revoke(
        Request $request,
        string $organizationPublicId,
        string $scopePublicId
    ): JsonResponse {
        $data = $request->validate([
            'reason' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        return ApiResponse::success(
            $this->roles->revoke(
                $request,
                $request->user(),
                $organizationPublicId,
                $scopePublicId,
                $data['reason']
            ),
            'Organization role revoked successfully.'
        );
    }
}