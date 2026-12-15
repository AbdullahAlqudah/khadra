<?php

namespace App\Modules\Workforce\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AdminEmployeeDocumentService
{
    private const DISK = 'local';
    private const MAX_DOCUMENTS = 20;

    private const MIME_EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    private function organization(string $publicId): object
    {
        $organization = DB::table('organizations')
            ->where('public_id', $publicId)
            ->whereNull('deleted_at')
            ->first();

        abort_unless($organization, 404);

        return $organization;
    }

    private function employee(
        int $organizationId,
        string $publicId
    ): object {
        $employee = DB::table('employees as e')
            ->join(
                'organization_members as m',
                'm.id',
                '=',
                'e.organization_member_id'
            )
            ->where('e.public_id', $publicId)
            ->where('m.organization_id', $organizationId)
            ->first(['e.id', 'e.public_id', 'e.employee_number']);

        abort_unless($employee, 404);

        return $employee;
    }

    private function documentQuery(int $employeeId)
    {
        return DB::table('employee_documents as d')
            ->join('media_files as m', 'm.id', '=', 'd.media_file_id')
            ->where('d.employee_id', $employeeId)
            ->whereNull('m.deleted_at')
            ->select([
                'd.id',
                'd.employee_id',
                'd.document_type',
                'd.title',
                'd.issued_at',
                'd.expires_at',
                'd.status',
                'd.created_at',
                'm.public_id as media_public_id',
                'm.original_name',
                'm.mime_type',
                'm.size_bytes',
                'm.scan_status',
            ]);
    }

    public function index(
        string $organizationPublicId,
        string $employeePublicId,
        array $filters = []
    ): array {
        $organization = $this->organization($organizationPublicId);

        $employee = $this->employee(
            $organization->id,
            $employeePublicId
        );

        $query = $this->documentQuery($employee->id);

        if (!empty($filters['document_type'])) {
            $query->where(
                'd.document_type',
                $filters['document_type']
            );
        }

        if (!empty($filters['status'])) {
            $query->where('d.status', $filters['status']);
        }

        $documents = $query
            ->orderByDesc('d.created_at')
            ->paginate(20);

        return [
            'items' => $documents->items(),
            'meta' => [
                'current_page' => $documents->currentPage(),
                'last_page' => $documents->lastPage(),
                'per_page' => $documents->perPage(),
                'total' => $documents->total(),
            ],
        ];
    }

    public function show(
        string $organizationPublicId,
        string $employeePublicId,
        int $documentId
    ): object {
        $organization = $this->organization($organizationPublicId);

        $employee = $this->employee(
            $organization->id,
            $employeePublicId
        );

        $document = $this->documentQuery($employee->id)
            ->where('d.id', $documentId)
            ->first();

        abort_unless($document, 404);

        return $document;
    }

    public function upload(
        string $organizationPublicId,
        string $employeePublicId,
        UploadedFile $file,
        array $data,
        int $actorId
    ): object {
        $mimeType = $file->getMimeType();
        $extension = self::MIME_EXTENSIONS[$mimeType] ?? null;

        if (!$file->isValid() || !$extension) {
            throw ValidationException::withMessages([
                'file' => 'Unsupported or invalid document.',
            ]);
        }

        $checksum = hash_file('sha256', $file->getRealPath());

        if ($checksum === false) {
            throw new \RuntimeException(
                'Unable to calculate document checksum.'
            );
        }

        $mediaPublicId = (string) Str::ulid();
        $storedName = $mediaPublicId . '.' . $extension;
        $directory = 'employee-documents/' . now()->format('Y/m');
        $path = null;

        try {
            $documentId = DB::transaction(function () use (
                $organizationPublicId,
                $employeePublicId,
                $file,
                $data,
                $actorId,
                $mimeType,
                $extension,
                $checksum,
                $mediaPublicId,
                $storedName,
                $directory,
                &$path
            ) {
                $organization = $this->organization(
                    $organizationPublicId
                );

                $employee = $this->employee(
                    $organization->id,
                    $employeePublicId
                );

                $count = DB::table('employee_documents')
                    ->where('employee_id', $employee->id)
                    ->count();

                if ($count >= self::MAX_DOCUMENTS) {
                    throw ValidationException::withMessages([
                        'file' => 'Maximum employee document limit reached.',
                    ]);
                }

                $duplicate = DB::table('employee_documents as d')
                    ->join('media_files as m', 'm.id', '=', 'd.media_file_id')
                    ->where('d.employee_id', $employee->id)
                    ->where('m.checksum', $checksum)
                    ->whereNull('m.deleted_at')
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'file' => 'This document has already been uploaded.',
                    ]);
                }

                $path = Storage::disk(self::DISK)->putFileAs(
                    $directory,
                    $file,
                    $storedName,
                    ['visibility' => 'private']
                );

                if (!$path) {
                    throw new \RuntimeException(
                        'Unable to store employee document.'
                    );
                }

                $mediaId = DB::table('media_files')->insertGetId([
                    'public_id' => $mediaPublicId,
                    'uploaded_by_user_id' => $actorId,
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

                return DB::table('employee_documents')->insertGetId([
                    'employee_id' => $employee->id,
                    'media_file_id' => $mediaId,
                    'document_type' => $data['document_type'],
                    'title' => $data['title'],
                    'issued_at' => $data['issued_at'] ?? null,
                    'expires_at' => $data['expires_at'] ?? null,
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }, 1);

            return $this->show(
                $organizationPublicId,
                $employeePublicId,
                $documentId
            );
        } catch (Throwable $exception) {
            if ($path) {
                try {
                    $registered = DB::table('media_files')
                        ->where('disk', self::DISK)
                        ->where('path', $path)
                        ->exists();

                    if (!$registered) {
                        Storage::disk(self::DISK)->delete($path);
                    }
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            throw $exception;
        }
    }

    public function update(
        string $organizationPublicId,
        string $employeePublicId,
        int $documentId,
        array $data
    ): object {
        return DB::transaction(function () use (
            $organizationPublicId,
            $employeePublicId,
            $documentId,
            $data
        ) {
            $organization = $this->organization($organizationPublicId);

            $employee = $this->employee(
                $organization->id,
                $employeePublicId
            );

            $document = DB::table('employee_documents')
                ->where('id', $documentId)
                ->where('employee_id', $employee->id)
                ->lockForUpdate()
                ->first();

            abort_unless($document, 404);

            DB::table('employee_documents')
                ->where('id', $documentId)
                ->update([
                    'document_type' => $data['document_type'],
                    'title' => $data['title'],
                    'issued_at' => $data['issued_at'] ?? null,
                    'expires_at' => $data['expires_at'] ?? null,
                    'updated_at' => now(),
                ]);

            return $this->show(
                $organizationPublicId,
                $employeePublicId,
                $documentId
            );
        }, 3);
    }

    public function download(
        string $organizationPublicId,
        string $employeePublicId,
        int $documentId
    ): StreamedResponse {
        $document = $this->show(
            $organizationPublicId,
            $employeePublicId,
            $documentId
        );

        $media = DB::table('media_files')
            ->where('public_id', $document->media_public_id)
            ->whereNull('deleted_at')
            ->first();

        abort_unless($media, 404);

        abort_unless(
            $media->disk === self::DISK
                && $media->visibility === 'private'
                && $media->status === 'active'
                && $media->scan_status === 'clean',
            403,
            'Document is not available until security scanning is complete.'
        );

        $disk = Storage::disk(self::DISK);

        abort_unless($disk->exists($media->path), 404);

        return response()->streamDownload(
            function () use ($disk, $media) {
                $stream = $disk->readStream($media->path);

                if ($stream === false) {
                    throw new \RuntimeException(
                        'Unable to read employee document.'
                    );
                }

                try {
                    fpassthru($stream);
                } finally {
                    fclose($stream);
                }
            },
            'employee-document-' . $documentId . '.' . $media->extension,
            [
                'Content-Type' => 'application/octet-stream',
                'Cache-Control' => 'no-store, private',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
