<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminOrganizationController
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'string', 'max:50'],
            'verification_status' => ['nullable', 'string', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $organizations = DB::table('organizations')
            ->whereNull('deleted_at')
            ->select([
                'public_id',
                'legal_name',
                'commercial_name',
                'registration_number',
                'organization_kind',
                'business_email',
                'business_phone',
                'status',
                'verification_status',
                'created_at',
            ])
            ->when(
                $filters['search'] ?? null,
                function ($query, $search) {
                    $query->where(function ($query) use ($search) {
                        $query
                            ->where('legal_name', 'like', "%{$search}%")
                            ->orWhere('commercial_name', 'like', "%{$search}%")
                            ->orWhere('registration_number', 'like', "%{$search}%");
                    });
                }
            )
            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) =>
                    $query->where('status', $status)
            )
            ->when(
                $filters['verification_status'] ?? null,
                fn ($query, $status) =>
                    $query->where('verification_status', $status)
            )
            ->orderByDesc('id')
            ->paginate(20);

        return ApiResponse::success(
            $organizations->items(),
            'Organizations retrieved successfully.',
            200,
            [
                'current_page' => $organizations->currentPage(),
                'last_page' => $organizations->lastPage(),
                'per_page' => $organizations->perPage(),
                'total' => $organizations->total(),
            ]
        );
    }

    public function show(string $publicId): JsonResponse
    {
        $organization = DB::table('organizations')
            ->where('public_id', $publicId)
            ->whereNull('deleted_at')
            ->first();

        abort_unless($organization, 404);

        $members = DB::table('organization_members as members')
            ->join('users', 'users.id', '=', 'members.user_id')
            ->where('members.organization_id', $organization->id)
            ->where('members.status', 'active')
            ->whereNull('members.left_at')
            ->whereNull('users.deleted_at')
            ->select([
                'users.public_id',
                'users.name',
                'users.email',
                'members.membership_role',
                'members.status',
                'members.joined_at',
            ])
            ->orderBy('members.id')
            ->paginate(20);

        unset($organization->id);

        return ApiResponse::success([
            'organization' => $organization,
            'members' => $members,
        ]);
    }
}