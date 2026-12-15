<?php

namespace App\Modules\Partners\Http\Controllers;

use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPartnerController
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'string', 'max:50'],
            'partner_type' => [
                'nullable',
                'in:individual,organization',
            ],
            'verification_status' => [
                'nullable',
                'string',
                'max:50',
            ],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $partners = DB::table('partners')
            ->leftJoin(
                'users',
                'users.id',
                '=',
                'partners.user_id'
            )
            ->leftJoin(
                'organizations',
                'organizations.id',
                '=',
                'partners.organization_id'
            )
            ->whereNull('users.deleted_at')
            ->whereNull('organizations.deleted_at')
            ->select([
                'partners.public_id',
                'partners.partner_number',
                'partners.partner_type',
                'partners.status',
                'partners.verification_status',
                'partners.verified_at',
                'partners.created_at',
                'users.name as individual_name',
                'organizations.legal_name as organization_name',
                'organizations.commercial_name',
            ])
            ->when(
                $filters['search'] ?? null,
                function ($query, $search) {
                    $query->where(function ($query) use ($search) {
                        $query
                            ->where('partners.partner_number', 'like', "%{$search}%")
                            ->orWhere('users.name', 'like', "%{$search}%")
                            ->orWhere('organizations.legal_name', 'like', "%{$search}%")
                            ->orWhere('organizations.commercial_name', 'like', "%{$search}%");
                    });
                }
            )
            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) =>
                    $query->where('partners.status', $status)
            )
            ->when(
                $filters['partner_type'] ?? null,
                fn ($query, $type) =>
                    $query->where('partners.partner_type', $type)
            )
            ->when(
                $filters['verification_status'] ?? null,
                fn ($query, $status) =>
                    $query->where('partners.verification_status', $status)
            )
            ->orderByDesc('partners.id')
            ->paginate(20);

        return ApiResponse::success(
            $partners->items(),
            'Partners retrieved successfully.',
            200,
            [
                'current_page' => $partners->currentPage(),
                'last_page' => $partners->lastPage(),
                'per_page' => $partners->perPage(),
                'total' => $partners->total(),
            ]
        );
    }

    public function show(string $publicId): JsonResponse
    {
        $partner = DB::table('partners')
            ->leftJoin('users', 'users.id', '=', 'partners.user_id')
            ->leftJoin(
                'organizations',
                'organizations.id',
                '=',
                'partners.organization_id'
            )
            ->where('partners.public_id', $publicId)
            ->whereNull('users.deleted_at')
            ->whereNull('organizations.deleted_at')
            ->select([
                'partners.id',
                'partners.public_id',
                'partners.partner_number',
                'partners.partner_type',
                'partners.status',
                'partners.verification_status',
                'partners.verified_at',
                'partners.created_at',
                'users.name as individual_name',
                'users.email as individual_email',
                'organizations.legal_name as organization_name',
                'organizations.public_id as organization_public_id',
            ])
            ->first();

        abort_unless($partner, 404);

        $activities = DB::table('partner_activities')
            ->join(
                'activities',
                'activities.id',
                '=',
                'partner_activities.activity_id'
            )
            ->where('partner_activities.partner_id', $partner->id)
            ->select([
                'partner_activities.public_id',
                'activities.code',
                'activities.name_ar',
                'activities.name_en',
                'partner_activities.status',
                'partner_activities.verification_status',
                'partner_activities.approval_status',
                'partner_activities.license_expires_at',
                'partner_activities.approved_at',
                'partner_activities.suspended_at',
                'partner_activities.suspension_reason',
            ])
            ->orderBy('partner_activities.id')
            ->get();

        unset($partner->id);

        return ApiResponse::success([
            'partner' => $partner,
            'activities' => $activities,
        ]);
    }
}