<?php

namespace App\Shared\Models\Media;

use App\Models\User;
use App\Modules\Workforce\Models\EmployeeDocument;
use App\Shared\Models\BaseModel;
use App\Shared\Models\Verification\VerificationDocument;
use App\Shared\Models\Professional\ProfessionalQualification;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MediaFile extends BaseModel
{
    use HasPublicId;
    use SoftDeletes;

    protected $table = 'media_files';

    protected $hidden = [
        'disk',
        'path',
        'stored_name',
        'checksum',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'metadata' => 'array',
            'scanned_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'uploaded_by_user_id'
        );
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MediaAttachment::class);
    }

    public function avatarUsers(): HasMany
    {
        return $this->hasMany(
            User::class,
            'avatar_media_id'
        );
    }

    public function verificationDocuments(): HasMany
    {
        return $this->hasMany(
            VerificationDocument::class
        );
    }

    public function professionalQualifications(): HasMany
    {
        return $this->hasMany(
            ProfessionalQualification::class
        );
    }

    public function employeeDocuments(): HasMany
    {
        return $this->hasMany(
            EmployeeDocument::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | File Type Helpers
    |--------------------------------------------------------------------------
    */

    public function isImage(): bool
    {
        return str_starts_with(
            (string) $this->mime_type,
            'image/'
        );
    }

    public function isVideo(): bool
    {
        return str_starts_with(
            (string) $this->mime_type,
            'video/'
        );
    }

    public function isAudio(): bool
    {
        return str_starts_with(
            (string) $this->mime_type,
            'audio/'
        );
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }

    /*
    |--------------------------------------------------------------------------
    | Visibility & Security
    |--------------------------------------------------------------------------
    */

    public function isPublic(): bool
    {
        return $this->visibility === 'public';
    }

    public function isPrivate(): bool
    {
        return $this->visibility === 'private';
    }

    public function isReady(): bool
    {
        return $this->status === 'ready';
    }

    public function hasPassedSecurityScan(): bool
    {
        return $this->scan_status === 'clean'
            && $this->scanned_at !== null;
    }

    public function isQuarantined(): bool
    {
        return $this->status === 'quarantined';
    }

    public function isAvailable(): bool
    {
        return $this->isReady()
            && $this->hasPassedSecurityScan()
            && !$this->trashed();
    }

    public function hasSensitiveReferences(): bool
    {
        return $this->verificationDocuments()->exists()
            || $this->professionalQualifications()->exists()
            || $this->employeeDocuments()->exists();
    }

    public function canBePubliclyAccessed(): bool
    {
        return $this->isPublic()
            && $this->isAvailable()
            && !$this->hasSensitiveReferences();
    }

    /*
    |--------------------------------------------------------------------------
    | File Size Accessors
    |--------------------------------------------------------------------------
    */

    public function getSizeInKilobytesAttribute(): float
    {
        return round(
            $this->size_bytes / 1024,
            2
        );
    }

    public function getSizeInMegabytesAttribute(): float
    {
        return round(
            $this->size_bytes / 1048576,
            2
        );
    }
}