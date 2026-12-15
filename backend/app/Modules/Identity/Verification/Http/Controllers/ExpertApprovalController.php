<?php

namespace App\Modules\Identity\Verification\Http\Controllers;

use App\Modules\Identity\Verification\Services\ExpertApprovalService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExpertApprovalController
{
    public function __construct(
        private readonly ExpertApprovalService $approval
    ) {}

    public function index(): JsonResponse
    {
        $profiles = DB::table('expert_profiles as profiles')
            ->join(
                'users',
                'users.id',
                '=',
                'profiles.user_id'
            )
            ->where('profiles.status', 'pending')
            ->where('users.status', 'active')
            ->whereNull('users.deleted_at')
            ->select([
                'profiles.public_id',
                'users.name',
                'profiles.professional_title_ar',
                'profiles.professional_title_en',
                'profiles.years_of_experience',
                'profiles.verification_status',
                'profiles.status',
                'profiles.created_at',
            ])
            ->orderBy('profiles.created_at')
            ->paginate(20);

        return ApiResponse::success($profiles);
    }

    public function approve(
        Request $request,
        string $publicId
    ): JsonResponse {
        return ApiResponse::success(
            $this->approval->approve(
                $request,
                $request->user(),
                $publicId
            ),
            'Expert profile approved successfully.'
        );
    }

    public function publication(
        Request $request
    ): JsonResponse {
        $data = $request->validate([
            'is_public' => ['required', 'boolean'],
        ]);

        return ApiResponse::success(
            $this->approval->setPublication(
                $request,
                $request->user(),
                (bool) $data['is_public']
            ),
            'Publication status updated successfully.'
        );
    }
}