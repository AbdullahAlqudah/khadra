<?php

namespace App\Shared\Models\Verification;

use App\Shared\Models\BaseModel;
use App\Shared\Models\Media\MediaFile;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationDocument extends BaseModel
{
    use HasPublicId;

    protected $table = 'verification_documents';

    protected $hidden = [
        'document_number',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'document_number' => 'encrypted',
            'issued_at' => 'date',
            'expires_at' => 'date',
        ];
    }

    public function verificationRequest(): BelongsTo
    {
        return $this->belongsTo(
            VerificationRequest::class
        );
    }

    public function mediaFile(): BelongsTo
    {
        return $this->belongsTo(
            MediaFile::class
        );
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->lt(today());
    }

    public function hasValidDates(): bool
    {
        if (
            $this->issued_at !== null
            && $this->issued_at->gt(today())
        ) {
            return false;
        }

        if (
            $this->issued_at === null
            || $this->expires_at === null
        ) {
            return true;
        }

        return $this->expires_at->greaterThanOrEqualTo(
            $this->issued_at
        );
    }

    public function hasAvailableFile(): bool
    {
        return $this->mediaFile?->isAvailable()
            ?? false;
    }

    public function isValidDocument(): bool
    {
        return $this->isApproved()
            && !$this->isExpired()
            && $this->hasValidDates()
            && $this->hasAvailableFile();
    }
}