<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Services\ProfileManagementService;
use App\Modules\Identity\Http\Requests\UpdateProfileRequest;
use App\Modules\Identity\Http\Requests\UpdatePreferencesRequest;
use App\Modules\Identity\Http\Resources\ProfileResource;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ProfileController
{
    public function __construct(
        private readonly ProfileManagementService $profiles
    ) {}

    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(
            new ProfileResource($request->user()),
            'Profile retrieved successfully.'
        );
    }

    public function update(
        UpdateProfileRequest $request
    ): JsonResponse {
        $user = $this->profiles->updateProfile(
            $request,
            $request->user(),
            $request->validated()
        );

        return ApiResponse::success(
            new ProfileResource($user),
            'Profile updated successfully.'
        );
    }

    public function preferences(
        Request $request
    ): JsonResponse {
        return ApiResponse::success(
            $this->profiles->getPreferences(
                $request->user()
            ),
            'Preferences retrieved successfully.'
        );
    }

    public function updatePreferences(
        UpdatePreferencesRequest $request
    ): JsonResponse {
        return ApiResponse::success(
            $this->profiles->updatePreferences(
                $request,
                $request->user(),
                $request->validated()
            ),
            'Preferences updated successfully.'
        );
    }

    public function preferenceOptions(): JsonResponse
    {
        return ApiResponse::success([
            'languages' => DB::table('languages')
                ->where('is_active', true)
                ->select(['id', 'code'])
                ->orderBy('id')
                ->get(),

            'currencies' => DB::table('currencies')
                ->where('is_active', true)
                ->select(['id', 'code'])
                ->orderBy('id')
                ->get(),

            'themes' => [
                'light',
                'dark',
                'system',
            ],

            'timezones' =>
                \DateTimeZone::listIdentifiers(),
        ]);
    }
}