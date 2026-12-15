<?php

namespace App\Shared\Models\Professional;

use App\Models\User;
use App\Shared\Models\BaseModel;
use App\Shared\Models\Media\MediaFile;
use App\Shared\Models\Verification\VerificationRequest;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfessionalQualification extends BaseModel
{
    use HasPublicId;

    protected $table = 'professional_qualifications';

    protected $fillable = [
        'qualification_type',
        'title_ar',
        'title_en',
        'issuing_institution',
        'certificate_number',
        'issued_at',
        'expires_at',
    ];

    protected $hidden = [
        'certificate_number',
    ];

    protected function casts(): array
    {
        return [
            'certificate_number' => 'encrypted',
            'issued_at' => 'date',
            'expires_at' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(
            Specialization::class
        );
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

    public function isVerified(): bool
    {
        return $this->verification_status === 'verified';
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

        return $this->expires_at
            ->greaterThanOrEqualTo($this->issued_at);
    }

    public function hasAvailableCertificate(): bool
    {
        return $this->mediaFile?->isAvailable()
            ?? false;
    }

    public function hasValidVerification(): bool
    {
        $request = $this->verificationRequest;

        return $request !== null
            && $this->user_id !== null
            && $request->user_id !== null
            && $request->target_type === 'user'
            && (string) $request->user_id
                === (string) $this->user_id
            && $request->isVerificationValid();
    }

    public function isQualificationValid(): bool
    {
        return $this->isVerified()
            && !$this->isExpired()
            && $this->hasValidDates()
            && $this->hasAvailableCertificate()
            && $this->hasValidVerification();
    }
}