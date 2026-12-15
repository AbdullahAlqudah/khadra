<?php

namespace App\Shared\Models\Verification;

use App\Models\User;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationReview extends BaseModel
{
    protected $table = 'verification_reviews';

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function verificationRequest(): BelongsTo
    {
        return $this->belongsTo(
            VerificationRequest::class
        );
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'reviewer_user_id'
        );
    }

    public function isApproved(): bool
    {
        return $this->decision === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->decision === 'rejected';
    }

    public function requiresChanges(): bool
    {
        return $this->decision === 'changes_requested';
    }

    public function isSelfReview(): bool
    {
        $request = $this->verificationRequest;

        return $request !== null
            && $this->reviewer_user_id !== null
            && (string) $this->reviewer_user_id
                === (string) $request->submitted_by_user_id;
    }
}