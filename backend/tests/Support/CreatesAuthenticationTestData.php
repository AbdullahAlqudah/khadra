<?php

namespace Tests\Support;

use App\Models\User;
use App\Modules\Identity\Models\UserSecuritySetting;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

trait CreatesAuthenticationTestData
{
    protected const TEST_PASSWORD = 'KhadraTest123!';

    protected function createAuthenticationUser(
        array $attributes = []
    ): User {
        $user = new User();

        $user->forceFill(array_merge([
            'name' => 'KHADRA Authentication Test',

            'email' => Str::uuid() . '@example.com',

            'password' => Hash::make(self::TEST_PASSWORD),

            'status' => 'active',

            'email_verified_at' => now(),
        ], $attributes))->save();

        return $user;
    }

    protected function createTwoFactorSettings(
        User $user,
        array $attributes = []
    ): UserSecuritySetting {
        $google2fa = app(Google2FA::class);

        $security = new UserSecuritySetting();

        $security->forceFill(array_merge([
            'user_id' => $user->getKey(),

            'two_factor_secret' =>
                $google2fa->generateSecretKey(32),

            'two_factor_confirmed_at' => now(),

            'two_factor_setup_expires_at' => null,

            'two_factor_recovery_codes' => [],

            'last_used_totp_step' => null,

            'security_version' => 1,

            'login_notifications' => true,
        ], $attributes))->save();

        return $security;
    }

    protected function generateCurrentOtp(
        UserSecuritySetting $security
    ): string {
        return app(Google2FA::class)->getCurrentOtp(
            $security->two_factor_secret
        );
    }

    protected function configureAuthenticationRequests(): void
    {
        $this->withHeaders([
            'Accept' => 'application/json',

            'Origin' => 'http://localhost:5173',

            'Referer' => 'http://localhost:5173/',
        ]);
    }

    protected function loginCredentials(
        User $user,
        ?string $password = null
    ): array {
        return [
            'email' => $user->email,

            'password' => $password ?? self::TEST_PASSWORD,
        ];
    }
}