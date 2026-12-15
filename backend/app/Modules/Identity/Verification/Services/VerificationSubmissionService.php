<?php

namespace App\Modules\Identity\Verification\Services;

use App\Models\User;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerificationSubmissionService
{
    private const REQUIRED_DOCUMENTS = [
        'identity' => [
            'national_id',
            'passport',
        ],

        'organization_registration' => [
            'organization_registration',
            'commercial_registration',
        ],

        'partner_verification' => [
            'national_id',
            'passport',
            'organization_registration',
            'commercial_registration',
        ],

        'supplier_license' => [
            'supplier_license',
        ],

        'nursery_license' => [
            'nursery_license',
        ],

        'service_provider_license' => [
            'service_provider_license',
        ],

        'marketplace_seller_verification' => [
            'national_id',
            'commercial_registration',
            'organization_registration',
            'professional_license',
        ],

        'agricultural_expert_verification' => [
            'academic_certificate',
            'professional_certificate',
            'professional_license',
        ],

        'professional_qualification' => [
            'academic_certificate',
            'professional_certificate',
        ],
    ];

    public function __construct(
        private readonly VerificationAccessService $access,
        private readonly VerificationRequestService $requests,
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents
    ) {}

    public function submit(
        Request $request,
        User $actor,
        string $publicId
    ): object {
        return DB::transaction(function () use (
            $request,
            $actor,
            $publicId
        ) {
            $actor = User::query()
                ->whereKey($actor->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $this->sessionSecurity->isValid(
                    $request,
                    $actor
                ),
                403
            );

            $verification = DB::table(
                'verification_requests'
            )
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->first();

            abort_unless($verification, 404);

            abort_unless(
                $this->access->canManageRequest(
                    $actor,
                    $verification
                ),
                404
            );

            if (!in_array(
                $verification->status,
                ['draft', 'changes_requested'],
                true
            )) {
                throw ValidationException::withMessages([
                    'status' =>
                        'This request cannot be submitted.',
                ]);
            }

            $type = DB::table('verification_types')
                ->where(
                    'id',
                    $verification->verification_type_id
                )
                ->where('is_active', true)
                ->first();

            abort_unless($type, 422);

            $documents = DB::table(
                'verification_documents as documents'
            )
                ->join(
                    'media_files as media',
                    'media.id',
                    '=',
                    'documents.media_file_id'
                )
                ->where(
                    'documents.verification_request_id',
                    $verification->id
                )
                ->select([
                    'documents.id',
                    'documents.document_type',
                    'documents.expires_at',
                    'documents.status as document_status',
                    'media.status as media_status',
                    'media.scan_status',
                    'media.visibility',
                    'media.deleted_at',
                ])
                ->lockForUpdate()
                ->get();

            if ($documents->isEmpty()) {
                throw ValidationException::withMessages([
                    'documents' =>
                        'At least one document is required.',
                ]);
            }

            foreach ($documents as $document) {
                if (
                    $document->scan_status !== 'clean'
                    || $document->media_status !== 'active'
                    || $document->visibility !== 'private'
                    || $document->deleted_at !== null
                ) {
                    throw ValidationException::withMessages([
                        'documents' =>
                            'All documents must pass security scanning.',
                    ]);
                }

                if (
                    $document->expires_at !== null
                    && $document->expires_at
                        < now()->toDateString()
                ) {
                    throw ValidationException::withMessages([
                        'documents' =>
                            'Expired documents cannot be submitted.',
                    ]);
                }
            }

            $requiredTypes =
                self::REQUIRED_DOCUMENTS[$type->code]
                    ?? [];

            if ($requiredTypes === []) {
                throw ValidationException::withMessages([
                    'verification_type' =>
                        'Document requirements are not configured.',
                ]);
            }

            $matchingDocuments = $documents->filter(
                fn ($document) => in_array(
                    $document->document_type,
                    $requiredTypes,
                    true
                )
            );

            if ($matchingDocuments->isEmpty()) {
                throw ValidationException::withMessages([
                    'documents' =>
                        'Required verification documents are missing.',
                ]);
            }

            if ($type->requires_expiry_date) {
                $hasExpiryDate = $matchingDocuments
                    ->contains(
                        fn ($document) =>
                            $document->expires_at !== null
                            && $document->expires_at
                                >= now()->toDateString()
                    );

                if (!$hasExpiryDate) {
                    throw ValidationException::withMessages([
                        'documents' =>
                            'A valid document expiry date is required.',
                    ]);
                }
            }

            DB::table('verification_requests')
                ->where('id', $verification->id)
                ->update([
                    'status' => 'submitted',

                    'submitted_by_user_id' => $actor->id,

                    'submitted_at' => now(),

                    'assigned_to_user_id' => null,

                    'resolved_at' => null,

                    'updated_at' => now(),
                ]);

            $this->securityEvents->record(
                $request,
                'verification.request.submitted',
                'info',
                'success',
                $actor
            );

            return $this->requests->find($publicId);

        }, 3);
    }

    public function cancel(
        Request $request,
        User $actor,
        string $publicId
    ): object {
        return DB::transaction(function () use (
            $request,
            $actor,
            $publicId
        ) {
            $actor = User::query()
                ->whereKey($actor->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $this->sessionSecurity->isValid(
                    $request,
                    $actor
                ),
                403
            );

            $verification = DB::table(
                'verification_requests'
            )
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->first();

            abort_unless($verification, 404);

            abort_unless(
                $this->access->canManageRequest(
                    $actor,
                    $verification
                ),
                404
            );

            if (!in_array(
                $verification->status,
                [
                    'draft',
                    'submitted',
                    'changes_requested',
                ],
                true
            )) {
                throw ValidationException::withMessages([
                    'status' =>
                        'This request cannot be cancelled.',
                ]);
            }

            DB::table('verification_requests')
                ->where('id', $verification->id)
                ->update([
                    'status' => 'cancelled',
                    'resolved_at' => now(),
                    'updated_at' => now(),
                ]);

            $this->securityEvents->record(
                $request,
                'verification.request.cancelled',
                'info',
                'success',
                $actor
            );

            return $this->requests->find($publicId);

        }, 3);
    }
}