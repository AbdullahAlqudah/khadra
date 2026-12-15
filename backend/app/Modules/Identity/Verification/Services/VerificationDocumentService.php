<?php

namespace App\Modules\Identity\Verification\Services;

use App\Models\User;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class VerificationDocumentService
{
    private const DISK = 'local';

    private const MAX_DOCUMENTS = 10;

    private const MIME_EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public function __construct(
        private readonly VerificationAccessService $access,
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents
    ) {}

    public function upload(
        Request $request,
        User $actor,
        string $requestPublicId,
        UploadedFile $file,
        array $data
    ): array {
        $mimeType = $file->getMimeType();

        $extension =
            self::MIME_EXTENSIONS[$mimeType] ?? null;

        if (!$extension || !$file->isValid()) {
            throw ValidationException::withMessages([
                'file' => 'Unsupported or invalid document.',
            ]);
        }

        $checksum = hash_file(
            'sha256',
            $file->getRealPath()
        );

        if ($checksum === false) {
            throw new \RuntimeException(
                'Unable to calculate file checksum.'
            );
        }

        $mediaPublicId = (string) Str::ulid();

        $storedName = $mediaPublicId . '.' . $extension;

        $directory = 'verification-documents/'
            . now()->format('Y/m');

        $path = null;

        try {
            return DB::transaction(function () use (
                $request,
                $actor,
                $requestPublicId,
                $file,
                $data,
                $mimeType,
                $extension,
                $checksum,
                $mediaPublicId,
                $storedName,
                $directory,
                &$path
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

                $verification = $this->findRequest(
                    $requestPublicId,
                    true
                );

                abort_unless(
                    $this->access->canManageRequest(
                        $actor,
                        $verification
                    ),
                    404
                );

                $this->ensureEditable($verification);

                $documentCount = DB::table(
                    'verification_documents'
                )
                    ->where(
                        'verification_request_id',
                        $verification->id
                    )
                    ->count();

                if ($documentCount >= self::MAX_DOCUMENTS) {
                    throw ValidationException::withMessages([
                        'file' =>
                        'Maximum document limit reached.',
                    ]);
                }

                $duplicate = DB::table(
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
                    ->where('media.checksum', $checksum)
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'file' =>
                        'This document has already been uploaded.',
                    ]);
                }

                $path = Storage::disk(self::DISK)
                    ->putFileAs(
                        $directory,
                        $file,
                        $storedName,
                        ['visibility' => 'private']
                    );

                if (!$path) {
                    throw new \RuntimeException(
                        'Unable to store document.'
                    );
                }

                $mediaId = DB::table('media_files')
                    ->insertGetId([
                        'public_id' => $mediaPublicId,

                        'uploaded_by_user_id' => $actor->id,

                        'disk' => self::DISK,

                        'path' => $path,

                        'original_name' => Str::limit(
                            basename(str_replace(
                                '\\',
                                '/',
                                $file->getClientOriginalName()
                            )),
                            255,
                            ''
                        ),

                        'stored_name' => $storedName,

                        'mime_type' => $mimeType,

                        'extension' => $extension,

                        'size_bytes' => $file->getSize(),

                        'checksum' => $checksum,

                        'visibility' => 'private',

                        'status' => 'pending',

                        'scan_status' => 'pending',

                        'created_at' => now(),

                        'updated_at' => now(),
                    ]);

                $documentPublicId = (string) Str::ulid();

                DB::table('verification_documents')
                    ->insert([
                        'public_id' => $documentPublicId,

                        'verification_request_id' =>
                        $verification->id,

                        'media_file_id' => $mediaId,

                        'document_type' =>
                        $data['document_type'],

                        'document_number' =>
                        $data['document_number'] ?? null,

                        'issuing_authority' =>
                        $data['issuing_authority'] ?? null,

                        'issued_at' =>
                        $data['issued_at'] ?? null,

                        'expires_at' =>
                        $data['expires_at'] ?? null,

                        'status' => 'pending',

                        'created_at' => now(),

                        'updated_at' => now(),
                    ]);

                $this->securityEvents->record(
                    $request,
                    'verification.document.uploaded',
                    'info',
                    'success',
                    $actor
                );

                return [
                    'public_id' => $documentPublicId,

                    'document_type' =>
                    $data['document_type'],

                    'mime_type' => $mimeType,

                    'size_bytes' => $file->getSize(),

                    'status' => 'pending',

                    'scan_status' => 'pending',
                ];
            }, 1);
        } catch (Throwable $exception) {
            if ($path) {
                try {
                    $registered = DB::table('media_files')
                        ->where('disk', self::DISK)
                        ->where('path', $path)
                        ->exists();

                    if (!$registered) {
                        Storage::disk(self::DISK)
                            ->delete($path);
                    }
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            throw $exception;
        }
    }

    public function index(
        User $actor,
        string $requestPublicId
    ): array {
        $verification = $this->findRequest(
            $requestPublicId
        );

        abort_unless(
            $this->access->canManageRequest(
                $actor,
                $verification
            ),
            404
        );

        return DB::table(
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
            ->whereNull('media.deleted_at')
            ->select([
                'documents.public_id',
                'documents.document_type',
                'documents.issuing_authority',
                'documents.issued_at',
                'documents.expires_at',
                'documents.status',
                'documents.review_notes',
                'documents.created_at',
                'media.original_name',
                'media.mime_type',
                'media.size_bytes',
                'media.scan_status',
            ])
            ->orderBy('documents.id')
            ->get()
            ->all();
    }

    public function download(
        Request $request,
        User $actor,
        string $requestPublicId,
        string $documentPublicId
    ): StreamedResponse {
        $verification = $this->findRequest(
            $requestPublicId
        );

        abort_unless(
            $this->access->canManageRequest(
                $actor,
                $verification
            ),
            404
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
            $document->disk === self::DISK
                && $document->visibility === 'private'
                && $document->status === 'active'
                && $document->scan_status === 'clean',
            403,
            'Document is not available for download.'
        );

        abort_unless(
            Storage::disk(self::DISK)
                ->exists($document->path),
            404
        );

        $this->securityEvents->record(
            $request,
            'verification.document.downloaded',
            'info',
            'success',
            $actor
        );

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk(self::DISK);

        return $disk->download(
            $document->path,

            'verification-document-'
                . $documentPublicId
                . '.'
                . $document->extension,

            [
                'Content-Type' =>
                'application/octet-stream',

                'Cache-Control' =>
                'no-store, private',

                'X-Content-Type-Options' =>
                'nosniff',
            ]
        );
    }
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
                    && $actor->email_verified_at
                    && $this->sessionSecurity->isValid(
                        $request,
                        $actor
                    ),
                403
            );

            $verification = $this->findRequest(
                $requestPublicId,
                true
            );

            abort_unless(
                $this->access->canManageRequest(
                    $actor,
                    $verification
                ),
                404
            );

            $this->ensureEditable($verification);

            $document = DB::table('verification_documents')
                ->where(
                    'verification_request_id',
                    $verification->id
                )
                ->where('public_id', $documentPublicId)
                ->lockForUpdate()
                ->first();

            abort_unless($document, 404);

            DB::table('verification_documents')
                ->where('id', $document->id)
                ->delete();

            $this->securityEvents->record(
                $request,
                'verification.document.removed',
                'info',
                'success',
                $actor
            );
        }, 3);
    }
    
    private function findRequest(
        string $publicId,
        bool $lock = false
    ): object {
        $query = DB::table('verification_requests')
            ->where('public_id', $publicId);

        if ($lock) {
            $query->lockForUpdate();
        }

        $verification = $query->first();

        abort_unless($verification, 404);

        return $verification;
    }

    private function ensureEditable(
        object $verification
    ): void {
        if (!in_array(
            $verification->status,
            ['draft', 'changes_requested'],
            true
        )) {
            throw ValidationException::withMessages([
                'status' =>
                'This verification request is not editable.',
            ]);
        }
    }
}
