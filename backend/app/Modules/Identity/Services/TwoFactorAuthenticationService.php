<?php

namespace App\Modules\Identity\Services;

use App\Models\User;
use App\Modules\Identity\Models\UserSecuritySetting;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorAuthenticationService
{
    public function __construct(
        private readonly Google2FA $google2fa
    ) {}

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function provisioningUri(
        string $email,
        string $secret
    ): string {
        return $this->google2fa->getQRCodeUrl(
            'KHADRA',
            $email,
            $secret
        );
    }

    public function verify(
        string $secret,
        string $code
    ): bool {
        if (!preg_match('/^[0-9]{6}$/D', $code)) {
            return false;
        }

        return $this->google2fa->verifyKey(
            $secret,
            $code,
            1
        );
    }

    public function verifyForLogin(
        User $user,
        string $code
    ): bool {
        if (!preg_match('/^[0-9]{6}$/D', $code)) {
            return false;
        }

        return DB::transaction(function () use ($user, $code) {

            $security = UserSecuritySetting::query()
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();

            if (!$security || !$security->hasTwoFactorEnabled()) {
                return false;
            }

            $lastUsedStep = (int) (
                $security->last_used_totp_step ?? 0
            );

            $matchedStep = $this->google2fa->verifyKeyNewer(
                $security->two_factor_secret,
                $code,
                $lastUsedStep,
                1
            );

            if (
                $matchedStep === false ||
                $matchedStep <= $lastUsedStep
            ) {
                return false;
            }

            $security->forceFill([
                'last_used_totp_step' => $matchedStep,
            ])->save();

            return true;
        }, 3);
    }
}