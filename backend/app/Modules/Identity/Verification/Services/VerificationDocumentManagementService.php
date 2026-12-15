<?php

namespace App\Modules\Identity\Verification\Services;

use App\Models\User;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VerificationDocumentManagementService
{
    public function __construct(
        private readonly VerificationAccessService $access,
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents
    ) {}

    public function remove(
        Request $request,
        User $actor,
        string $requestPublicId,
        string $documentPublicId
    ): void {
        DB::transaction(function () use (
            $request,
            $actor,
            $requestPublicId,
            $documentPublicId
        ) {
            $actor = User::query()
                ->whereKey($actor->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $actor->isActive()
                && $this->sessionSecurity->isValid(
                    $request,
                    $actor
                ),
                403
            );

            $verification = DB::table('verification_requests')
                ->where('public_id', $requestPublicId)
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
                    'status' => 'Request is not editable.',
                ]);
            }

            $document = DB::table('verification_documents')
                ->where(
                    'verification_request_id',
                    $verification->id
                )
                ->where('public_id', $documentPublicId)
                ->lockForUpdate()
                ->first();

            abort_unless($document, 404);

            $media = DB::table('media_files')
                ->where('id', $document->media_file_id)
                ->lockForUpdate()
                ->first();

            abort_unless($media, 404);

            DB::table('verification_documents')
                ->where('id', $document->id)
                ->delete();

            // Retain the private media record for controlled
            // retention and cleanup rather than deleting a
            // potentially shared physical file.

            $this->securityEvents->record(
                $request,
                'verification.document.removed',
                'info',
                'success',
                $actor
            );

        }, 3);
    }

    public function reviewerDownload(
        Request $request,
        User $actor,
        string $requestPublicId,
        string $documentPublicId
    ): StreamedResponse {
        abort_unless(
            $actor->isActive()
            && $actor->can('verifications.view')
            && $actor->can('verifications.approve')
            && $this->sessionSecurity->isValid(
                $request,
                $actor
            ),
            403
        );

        $verification = DB::table('verification_requests')
            ->where('public_id', $requestPublicId)
            ->first();

        abort_unless($verification, 404);

        abort_unless(
            $verification->status === 'under_review'
            && (int) $verification->assigned_to_user_id
                === (int) $actor->id,
            403
        );

        $document = DB::table(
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
            ->where(
                'documents.public_id',
                $documentPublicId
            )
            ->whereNull('media.deleted_at')
            ->select([
                'media.disk',
                'media.path',
                'media.extension',
                'media.visibility',
                'media.status',
                'media.scan_status',
            ])
            ->first();

        abort_unless($document, 404);

        abort_unless(
            $document->disk === 'local'
            && $document->visibility === 'private'
            && $document->status === 'active'
            && $document->scan_status === 'clean'
            && in_array(
                $document->extension,
                ['pdf', 'jpg', 'png'],
                true
            )
            && str_starts_with(
                $document->path,
                'verification-documents/'
            ),
            403
        );

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        abort_unless(
            $disk->exists($document->path),
            404
        );

        $this->securityEvents->record(
            $request,
            'verification.reviewer.document.downloaded',
            'info',
            'success',
            $actor
        );

        return $disk->download(
            $document->path,
            'verification-document-'
                . $documentPublicId
                . '.'
                . $document->extension,
            [
                'Content-Type' => 'application/octet-stream',
                'Cache-Control' => 'no-store, private',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function releaseReviewer(
        Request $request,
        User $actor,
        string $publicId
    ): array {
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
                $actor->isActive()
                && $actor->can('verifications.approve')
                && $this->sessionSecurity->isValid(
                    $request,
                    $actor
                ),
                403
            );

            $verification = DB::table('verification_requests')
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->first();

            abort_unless($verification, 404);

            abort_unless(
                $actor->hasRole('super_admin')
                || (int) $verification->assigned_to_user_id
                    === (int) $actor->id,
                403
            );

            if ($verification->status !== 'under_review') {
                throw ValidationException::withMessages([
                    'status' => 'Request is not under review.',
                ]);
            }

            DB::table('verification_requests')
                ->where('id', $verification->id)
                ->update([
                    'assigned_to_user_id' => null,
                    'status' => 'submitted',
                    'updated_at' => now(),
                ]);

            $this->securityEvents->record(
                $request,
                'verification.reviewer.released',
                'info',
                'success',
                $actor
            );

            return [
                'public_id' => $publicId,
                'status' => 'submitted',
            ];

        }, 3);
    }
}