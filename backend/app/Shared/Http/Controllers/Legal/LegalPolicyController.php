<?php

namespace App\Shared\Http\Controllers\Legal;

use App\Shared\Http\Responses\ApiResponse;
use App\Shared\Services\Legal\LegalPolicyService;
use App\Shared\Services\Legal\UserConsentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LegalPolicyController
{
    public function __construct(
        private readonly LegalPolicyService $policies,
        private readonly UserConsentService $consents
    ) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'language' => [
                'nullable',
                Rule::in(['ar', 'en']),
            ],
        ]);

        return ApiResponse::success(
            $this->policies->current(
                $data['language'] ?? 'ar'
            )
        );
    }

    public function show(
        Request $request,
        string $code
    ): JsonResponse {
        $data = $request->validate([
            'language' => [
                'nullable',
                Rule::in(['ar', 'en']),
            ],
        ]);

        return ApiResponse::success(
            $this->policies->show(
                $code,
                $data['language'] ?? 'ar'
            )
        );
    }

    public function pending(
        Request $request
    ): JsonResponse {
        $pending = $this->consents->pending(
            $request->user()
        );

        return ApiResponse::success([
            'requires_action' => count($pending) > 0,
            'policies' => $pending,
        ]);
    }

    public function history(
        Request $request
    ): JsonResponse {
        return ApiResponse::success(
            $this->consents->history(
                $request->user()
            )
        );
    }

    public function record(
        Request $request,
        string $publicId
    ): JsonResponse {
        $data = $request->validate([
            'language' => [
                'required',
                Rule::in(['ar', 'en']),
            ],

            'decision' => [
                'required',
                Rule::in(['accepted', 'declined']),
            ],

            'content_checksum' => [
                'required',
                'string',
                'regex:/^[a-f0-9]{64}$/',
            ],

            'user_id' => ['prohibited'],
            'recorded_at' => ['prohibited'],
            'ip_address' => ['prohibited'],
            'source' => ['prohibited'],
        ]);

        return ApiResponse::success(
            $this->consents->record(
                $request,
                $request->user(),
                $publicId,
                $data['language'],
                $data['content_checksum'],
                $data['decision']
            ),
            'Consent recorded successfully.'
        );
    }
}