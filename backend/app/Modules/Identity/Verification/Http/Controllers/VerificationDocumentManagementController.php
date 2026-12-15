<?php

namespace App\Modules\Identity\Verification\Http\Controllers;

use App\Modules\Identity\Verification\Services\VerificationDocumentManagementService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VerificationDocumentManagementController
{
    public function __construct(
        private readonly VerificationDocumentManagementService $documents
    ) {}

    public function destroy(
        Request $request,
        string $publicId,
        string $documentPublicId
    ): JsonResponse {
        $this->documents->remove(
            $request,
            $request->user(),
            $publicId,
            $documentPublicId
        );

        return ApiResponse::success(
            null,
            'Document removed successfully.'
        );
    }

    public function reviewerDownload(
        Request $request,
        string $publicId,
        string $documentPublicId
    ): StreamedResponse {
        return $this->documents->reviewerDownload(
            $request,
            $request->user(),
            $publicId,
            $documentPublicId
        );
    }

    public function releaseReviewer(
        Request $request,
        string $publicId
    ): JsonResponse {
        return ApiResponse::success(
            $this->documents->releaseReviewer(
                $request,
                $request->user(),
                $publicId
            ),
            'Request returned to the review queue.'
        );
    }
}