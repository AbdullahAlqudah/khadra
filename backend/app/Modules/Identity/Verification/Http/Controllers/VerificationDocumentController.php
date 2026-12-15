<?php

namespace App\Modules\Identity\Verification\Http\Controllers;

use App\Modules\Identity\Verification\Http\Requests\UploadVerificationDocumentRequest;
use App\Modules\Identity\Verification\Services\VerificationDocumentService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VerificationDocumentController
{
    public function __construct(
        private readonly VerificationDocumentService $documents
    ) {}

    public function index(
        Request $request,
        string $publicId
    ): JsonResponse {
        return ApiResponse::success(
            $this->documents->index(
                $request->user(),
                $publicId
            ),
            'Verification documents retrieved successfully.'
        );
    }

    public function store(
        UploadVerificationDocumentRequest $request,
        string $publicId
    ): JsonResponse {
        $document = $this->documents->upload(
            $request,
            $request->user(),
            $publicId,
            $request->file('file'),
            $request->validated()
        );

        return ApiResponse::success(
            $document,
            'Document uploaded and awaiting security scanning.',
            201
        );
    }

    public function download(
        Request $request,
        string $publicId,
        string $documentPublicId
    ): StreamedResponse {
        return $this->documents->download(
            $request,
            $request->user(),
            $publicId,
            $documentPublicId
        );
    }

    public function remove(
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
            'Verification document removed successfully.'
        );
    }
}
