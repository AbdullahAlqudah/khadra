<?php

namespace App\Modules\Identity\Verification\Http\Controllers;

use App\Modules\Identity\Verification\Services\PublicExpertDirectoryService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublicExpertDirectoryController
{
    public function __construct(
        private readonly PublicExpertDirectoryService $directory
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'specialization' => ['nullable', 'string', 'max:50'],
            'consultation' => ['nullable', Rule::in(['online', 'field'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:24'],
        ]);

        return ApiResponse::success(
            $this->directory->index($filters)
        )->header('Cache-Control', 'no-store');
    }

    public function show(string $publicId): JsonResponse
    {
        return ApiResponse::success(
            $this->directory->show($publicId)
        )->header('Cache-Control', 'no-store');
    }

    public function specializations(): JsonResponse
    {
        return ApiResponse::success(
            $this->directory->specializations()
        );
    }
}