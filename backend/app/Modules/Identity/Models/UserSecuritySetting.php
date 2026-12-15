<?php

namespace App\Modules\Identity\Models;

use App\Models\User;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSecuritySetting extends BaseModel
{
    protected $table = 'user_security_settings';

    protected $fillable = [
        'login_notifications',
    ];

    protected $hidden = [
        'two_factor_secret',
        'two_factor_recovery_codes',
        'last_used_totp_step',
        'security_version',
    ];

    protected function casts(): array
    {
        return [
            'two_factor_secret' => 'encrypted',

            'two_factor_recovery_codes' => 'encrypted:array',

            'two_factor_confirmed_at' => 'datetime',

            'two_factor_setup_expires_at' => 'datetime',

            'last_used_totp_step' => 'integer',

            'password_changed_at' => 'datetime',

            'security_version' => 'integer',

            'login_notifications' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return !empty($this->two_factor_secret)
            && $this->two_factor_confirmed_at !== null;
    }

    public function hasPendingTwoFactorSetup(): bool
    {
        return !empty($this->two_factor_secret)
            && $this->two_factor_confirmed_at === null
            && $this->two_factor_setup_expires_at !== null
            && $this->two_factor_setup_expires_at->isFuture();
    }

    public function hasExpiredTwoFactorSetup(): bool
    {
        return !empty($this->two_factor_secret)
            && $this->two_factor_confirmed_at === null
            && (
                $this->two_factor_setup_expires_at === null
                || $this->two_factor_setup_expires_at->isPast()
            );
    }

    public function remainingRecoveryCodes(): int
    {
        return count(
            $this->two_factor_recovery_codes ?? []
        );
    }
}