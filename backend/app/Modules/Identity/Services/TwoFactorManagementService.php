<?php

namespace App\Modules\Identity\Services;

use App\Models\User;
use App\Modules\Identity\Models\UserSecuritySetting;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorManagementService
{
    private const SETUP_EXPIRATION_MINUTES = 10;

    public function __construct(
        private readonly TwoFactorAuthenticationService $twoFactor,
        private readonly RecoveryCodeService $recoveryCodes,
        private readonly SecurityEventService $securityEvents,
        private readonly SessionSecurityService $sessionSecurity,
        private readonly Google2FA $google2fa
    ) {}

    public function status(User $user): array
    {
        $security = $user->securitySetting()->first();

        return [
            'enabled' =>
                $security?->hasTwoFactorEnabled() ?? false,

            'pending_confirmation' =>
                $security?->hasPendingTwoFactorSetup() ?? false,

            'setup_expired' =>
                $security?->hasExpiredTwoFactorSetup() ?? false,

            'setup_expires_at' =>
                $security?->two_factor_setup_expires_at,

            'confirmed_at' =>
                $security?->two_factor_confirmed_at,

            'remaining_recovery_codes' =>
                $security?->remainingRecoveryCodes() ?? 0,
        ];
    }

    public function setup(
        Request $request,
        User $user,
        string $password
    ): array {
        return $this->withVerificationLimit(
            $request,
            $user,
            function () use ($request, $user, $password) {

                return DB::transaction(function () use (
                    $request,
                    $user,
                    $password
                ) {
                    $user = $this->lockActiveUser(
                        $user,
                        $password
                    );

                    $security = $this->lockSecurity($user);

                    if ($security?->two_factor_confirmed_at !== null) {
                        throw ValidationException::withMessages([
                            'two_factor' =>
                                'Two-factor authentication is already enabled.',
                        ]);
                    }

                    if (!$security) {
                        $security = new UserSecuritySetting();

                        $security->forceFill([
                            'user_id' => $user->getKey(),
                            'security_version' => 1,
                            'login_notifications' => true,
                        ]);
                    }

                    $secret = $this->twoFactor->generateSecret();

                    $expiresAt = now()->addMinutes(
                        self::SETUP_EXPIRATION_MINUTES
                    );

                    $security->forceFill([
                        'two_factor_secret' => $secret,
                        'two_factor_recovery_codes' => null,
                        'two_factor_confirmed_at' => null,
                        'two_factor_setup_expires_at' => $expiresAt,
                        'last_used_totp_step' => null,
                    ])->save();

                    $this->securityEvents->record(
                        $request,
                        'auth.2fa.setup_started',
                        'info',
                        'success',
                        $user
                    );

                    return [
                        'secret' => $secret,

                        'provisioning_uri' =>
                            $this->twoFactor->provisioningUri(
                                $user->email,
                                $secret
                            ),

                        'expires_at' => $expiresAt,

                        'confirmation_required' => true,
                    ];
                }, 3);
            }
        );
    }

    public function confirm(
        Request $request,
        User $user,
        string $password,
        string $code
    ): array {
        return $this->withVerificationLimit(
            $request,
            $user,
            function () use ($request, $user, $password, $code) {

                $result = DB::transaction(function () use (
                    $request,
                    $user,
                    $password,
                    $code
                ) {
                    $user = $this->lockActiveUser(
                        $user,
                        $password
                    );

                    $security = $this->lockSecurity($user);

                    if (
                        !$security ||
                        !$security->hasPendingTwoFactorSetup()
                    ) {
                        throw ValidationException::withMessages([
                            'two_factor' =>
                                'No valid pending two-factor setup exists.',
                        ]);
                    }

                    $matchedStep = $this->google2fa->verifyKeyNewer(
                        $security->two_factor_secret,
                        $code,
                        0,
                        1
                    );

                    if ($matchedStep === false) {
                        throw ValidationException::withMessages([
                            'code' => 'Invalid authentication code.',
                        ]);
                    }

                    $codes = $this->recoveryCodes->generate();

                    $security->forceFill([
                        'two_factor_confirmed_at' => now(),

                        'two_factor_setup_expires_at' => null,

                        'last_used_totp_step' => $matchedStep,

                        'two_factor_recovery_codes' =>
                            $this->recoveryCodes->hashCodes($codes),

                        'security_version' =>
                            $security->security_version + 1,
                    ])->save();

                    $this->securityEvents->record(
                        $request,
                        'auth.2fa.enabled',
                        'info',
                        'success',
                        $user
                    );

                    return [
                        'enabled' => true,
                        'recovery_codes' => $codes,
                        'reauthentication_required' => true,
                    ];
                }, 3);

                $this->invalidateCurrentSession($request);

                return $result;
            }
        );
    }

    public function regenerateRecoveryCodes(
        Request $request,
        User $user,
        array $credentials
    ): array {
        return $this->withVerificationLimit(
            $request,
            $user,
            function () use ($request, $user, $credentials) {

                $result = DB::transaction(function () use (
                    $request,
                    $user,
                    $credentials
                ) {
                    $user = $this->lockActiveUser(
                        $user,
                        $credentials['password']
                    );

                    $this->verifySecondFactor(
                        $user,
                        $credentials
                    );

                    $codes = $this->recoveryCodes->regenerate($user);

                    $this->sessionSecurity->incrementVersion($user);

                    $this->securityEvents->record(
                        $request,
                        'auth.2fa.recovery_regenerated',
                        'medium',
                        'success',
                        $user
                    );

                    return [
                        'recovery_codes' => $codes,
                        'reauthentication_required' => true,
                    ];
                }, 3);

                $this->invalidateCurrentSession($request);

                return $result;
            }
        );
    }

    public function disable(
        Request $request,
        User $user,
        array $credentials
    ): void {
        $this->withVerificationLimit(
            $request,
            $user,
            function () use ($request, $user, $credentials) {

                DB::transaction(function () use (
                    $request,
                    $user,
                    $credentials
                ) {
                    $user = $this->lockActiveUser(
                        $user,
                        $credentials['password']
                    );

                    if ($user->hasAnyRole(['super_admin', 'admin'])) {
                        throw ValidationException::withMessages([
                            'two_factor' =>
                                'Two-factor authentication is required for administrative accounts.',
                        ]);
                    }

                    $this->verifySecondFactor(
                        $user,
                        $credentials
                    );

                    $security = $this->lockSecurity($user);

                    $security->forceFill([
                        'two_factor_secret' => null,
                        'two_factor_recovery_codes' => null,
                        'two_factor_confirmed_at' => null,
                        'two_factor_setup_expires_at' => null,
                        'last_used_totp_step' => null,

                        'security_version' =>
                            $security->security_version + 1,
                    ])->save();

                    $this->securityEvents->record(
                        $request,
                        'auth.2fa.disabled',
                        'medium',
                        'success',
                        $user
                    );
                }, 3);

                $this->invalidateCurrentSession($request);
            }
        );
    }

    private function lockActiveUser(
        User $user,
        string $password
    ): User {
        $currentUser = User::query()
            ->whereKey($user->getKey())
            ->lockForUpdate()
            ->first();

        if (
            !$currentUser ||
            !$currentUser->isActive() ||
            !$this->sessionSecurity->isValid($this->currentRequest(), $currentUser) ||
            !Hash::check($password, $currentUser->password)
        ) {
            throw ValidationException::withMessages([
                'password' => 'Invalid credentials or session.',
            ]);
        }

        return $currentUser;
    }

    private function currentRequest(): Request
    {
        return app(Request::class);
    }

    private function lockSecurity(
        User $user
    ): ?UserSecuritySetting {
        return UserSecuritySetting::query()
            ->where('user_id', $user->getKey())
            ->lockForUpdate()
            ->first();
    }

    private function verifySecondFactor(
        User $user,
        array $credentials
    ): void {
        $valid = !empty($credentials['recovery_code'])

            ? $this->recoveryCodes->consume(
                $user,
                $credentials['recovery_code']
            )

            : $this->twoFactor->verifyForLogin(
                $user,
                $credentials['code'] ?? ''
            );

        if (!$valid) {
            throw ValidationException::withMessages([
                'code' => 'Invalid authentication code.',
            ]);
        }
    }

    private function invalidateCurrentSession(
        Request $request
    ): void {
        \Illuminate\Support\Facades\Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();
    }

    private function withVerificationLimit(
        Request $request,
        User $user,
        callable $callback
    ): mixed {
        $key = 'auth:2fa:user:' . $user->getKey();

        return Cache::lock($key . ':lock', 60)
            ->block(5, function () use (
                $request,
                $user,
                $key,
                $callback
            ) {
                if (RateLimiter::tooManyAttempts($key, 5)) {
                    throw ValidationException::withMessages([
                        'code' => 'Too many authentication attempts.',
                    ])->status(429);
                }

                try {
                    $result = $callback();

                    RateLimiter::clear($key);

                    return $result;

                } catch (ValidationException $exception) {

                    RateLimiter::hit($key, 300);

                    $this->securityEvents->record(
                        $request,
                        'auth.2fa.management_failed',
                        'medium',
                        'failed',
                        $user
                    );

                    throw $exception;
                }
            });
    }
}