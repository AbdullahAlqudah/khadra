<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Policies\OrganizationPolicy;
use App\Modules\Organizations\Services\OrganizationRegistrationService;
use App\Modules\Organizations\Http\Requests\RegisterOrganizationRequest;
use App\Modules\Organizations\Http\Resources\OrganizationResource;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class OrganizationController
{
    public function __construct(
        private readonly OrganizationRegistrationService $registration,
        private readonly OrganizationPolicy $policy
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $this->policy->viewAny($user),
            403
        );

        $organizations = Organization::query()
            ->whereIn('id', function ($query) use ($user) {
                $query->select('organization_id')
                    ->from('organization_members')
                    ->where('user_id', $user->getKey())
                    ->where('status', 'active')
                    ->whereNull('left_at');
            })
            ->whereIn('status', ['active', 'pending'])
            ->latest('id')
            ->paginate(20);

        return ApiResponse::success(
            OrganizationResource::collection(
                $organizations->getCollection()
            ),
            'Organizations retrieved successfully.',
            200,
            [
                'current_page' =>
                    $organizations->currentPage(),

                'last_page' =>
                    $organizations->lastPage(),

                'per_page' =>
                    $organizations->perPage(),

                'total' =>
                    $organizations->total(),
            ]
        );
    }

    public function store(
        RegisterOrganizationRequest $request
    ): JsonResponse {
        abort_unless(
            $this->policy->create($request->user()),
            403
        );

        $organization = $this->registration->register(
            $request,
            $request->user(),
            $request->validated()
        );

        return ApiResponse::success(
            new OrganizationResource($organization),
            'Organization registered successfully.',
            201
        );
    }

    public function show(
        Request $request,
        string $publicId
    ): JsonResponse {
        $organization = Organization::query()
            ->where('public_id', $publicId)
            ->firstOrFail();

        abort_unless(
            $this->policy->view(
                $request->user(),
                $organization
            ),
            404
        );

        $membership = DB::table('organization_members')
            ->where('organization_id', $organization->getKey())
            ->where('user_id', $request->user()->getKey())
            ->where('status', 'active')
            ->whereNull('left_at')
            ->first();

        abort_unless($membership, 404);

        return ApiResponse::success([
            'organization' =>
                new OrganizationResource($organization),

            'membership' => [
                'role' => $membership->membership_role,
                'status' => $membership->status,
                'joined_at' => $membership->joined_at,
            ],
        ]);
    }
}