<?php

namespace App\Modules\Identity\Http\Controllers\Admin;

use App\Modules\Identity\Services\UserManagementService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserManagementController
{
    public function __construct(
        private readonly UserManagementService $users
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => [
                'nullable',
                Rule::in(['active', 'pending', 'suspended']),
            ],
            'role' => [
                'nullable',
                'string',
                Rule::exists('roles', 'name')
                    ->where('guard_name', 'web'),
            ],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $users = $this->users->index($filters);

        return ApiResponse::success(
            $users->items(),
            'Users retrieved successfully.',
            200,
            [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ]
        );
    }

    public function show(string $publicId): JsonResponse
    {
        return ApiResponse::success(
            $this->users->show($publicId)
        );
    }

    public function updateStatus(
        Request $request,
        string $publicId
    ): JsonResponse {
        $data = $request->validate([
            'status' => [
                'required',
                Rule::in(['active', 'suspended']),
            ],
        ]);

        return ApiResponse::success(
            $this->users->updateStatus(
                $request,
                $request->user(),
                $publicId,
                $data['status']
            ),
            'User status updated successfully.'
        );
    }
}