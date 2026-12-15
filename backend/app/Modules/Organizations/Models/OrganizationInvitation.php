<?php

namespace App\Modules\Organizations\Models;

use App\Models\User;
use App\Shared\Models\BaseModel;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationInvitation extends BaseModel
{
    use HasPublicId;

    protected $table = 'organization_invitations';

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(
            Organization::class
        );
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'invited_by_user_id'
        );
    }

    public function acceptedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'accepted_by_user_id'
        );
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->isPast();
    }

    public function isAccepted(): bool
    {
        return $this->status === 'accepted'
            && $this->accepted_at !== null;
    }

    public function isRevoked(): bool
    {
        return $this->status === 'revoked'
            || $this->revoked_at !== null;
    }

    public function isValid(): bool
    {
        return $this->isPending()
            && $this->expires_at !== null
            && !$this->isExpired()
            && !$this->isRevoked()
            && $this->accepted_at === null
            && $this->accepted_by_user_id === null;
    }
}