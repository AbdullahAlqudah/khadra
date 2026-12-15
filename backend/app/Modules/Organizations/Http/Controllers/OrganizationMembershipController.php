<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Models\OrganizationInvitation;
use App\Modules\Organizations\Services\OrganizationAccessService;
use App\Modules\Organizations\Services\OrganizationInvitationService;
use App\Modules\Organizations\Services\OrganizationMembershipService;
use App\Modules\Organizations\Http\Requests\InviteOrganizationMemberRequest;
use App\Modules\Organizations\Http\Requests\AcceptOrganizationInvitationRequest;
use App\Modules\Organizations\Http\Requests\UpdateMembershipRoleRequest;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class OrganizationMembershipController
{
    public function __construct(
        private readonly OrganizationAccessService $access,
        private readonly OrganizationInvitationService $invitations,
        private readonly OrganizationMembershipService $memberships
    ) {}

    public function index(
        Request $request,
        string $publicId
    ): JsonResponse {
        $organization = $this->findOrganization($publicId);

        abort_unless(
            $this->access->canManage(
                $request->user(),
                $organization
            ),
            403
        );

        $members = OrganizationMember::query()
            ->join('users', 'users.id', '=', 'organization_members.user_id')
            ->where('organization_members.organization_id', $organization->id)
            ->where('organization_members.status', 'active')
            ->whereNull('organization_members.left_at')
            ->whereNull('users.deleted_at')
            ->select([
                'users.public_id',
                'users.name',
                'users.email',
                'organization_members.membership_role',
                'organization_members.status',
                'organization_members.joined_at',
            ])
            ->orderBy('users.name')
            ->paginate(20);

        return ApiResponse::success(
            $members->items(),
            'Members retrieved successfully.',
            200,
            [
                'current_page' => $members->currentPage(),
                'last_page' => $members->lastPage(),
                'total' => $members->total(),
            ]
        );
    }

    public function invitations(
        Request $request,
        string $publicId
    ): JsonResponse {
        $organization = $this->findOrganization($publicId);

        abort_unless(
            $this->access->canManage(
                $request->user(),
                $organization
            ),
            403
        );

        $invitations = OrganizationInvitation::query()
            ->where('organization_id', $organization->id)
            ->select([
                'public_id',
                'email',
                'status',
                'expires_at',
                'accepted_at',
                'revoked_at',
                'created_at',
            ])
            ->latest('id')
            ->paginate(20);

        return ApiResponse::success(
            $invitations->items(),
            'Invitations retrieved successfully.',
            200,
            [
                'current_page' => $invitations->currentPage(),
                'last_page' => $invitations->lastPage(),
                'total' => $invitations->total(),
            ]
        );
    }

    public function invite(
        InviteOrganizationMemberRequest $request,
        string $publicId
    ): JsonResponse {
        $invitation = $this->invitations->invite(
            $request,
            $request->user(),
            $this->findOrganization($publicId),
            $request->validated('email')
        );

        return ApiResponse::success([
            'public_id' => $invitation->public_id,
            'email' => $invitation->email,
            'status' => $invitation->status,
            'expires_at' => $invitation->expires_at,
        ], 'Invitation sent successfully.', 201);
    }

    public function accept(
        AcceptOrganizationInvitationRequest $request
    ): JsonResponse {
        $membership = $this->invitations->accept(
            $request,
            $request->user(),
            $request->validated('token')
        );

        $organization = Organization::query()
            ->findOrFail($membership->organization_id);

        return ApiResponse::success([
            'organization_public_id' => $organization->public_id,
            'membership_role' => $membership->membership_role,
            'status' => $membership->status,
        ], 'Invitation accepted successfully.');
    }

    public function revoke(
        Request $request,
        string $publicId,
        string $invitationPublicId
    ): JsonResponse {
        $this->invitations->revoke(
            $request,
            $request->user(),
            $this->findOrganization($publicId),
            $invitationPublicId
        );

        return ApiResponse::success(
            null,
            'Invitation revoked successfully.'
        );
    }

    public function updateRole(
        UpdateMembershipRoleRequest $request,
        string $publicId,
        string $memberPublicId
    ): JsonResponse {
        $membership = $this->memberships->updateRole(
            $request,
            $request->user(),
            $this->findOrganization($publicId),
            $memberPublicId,
            $request->validated('membership_role')
        );

        return ApiResponse::success([
            'membership_role' => $membership->membership_role,
            'status' => $membership->status,
        ], 'Membership role updated successfully.');
    }

    public function remove(
        Request $request,
        string $publicId,
        string $memberPublicId
    ): JsonResponse {
        $this->memberships->remove(
            $request,
            $request->user(),
            $this->findOrganization($publicId),
            $memberPublicId
        );

        return ApiResponse::success(
            null,
            'Member removed successfully.'
        );
    }

    private function findOrganization(
        string $publicId
    ): Organization {
        return Organization::query()
            ->where('public_id', $publicId)
            ->firstOrFail();
    }
}