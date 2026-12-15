<?php

namespace App\Modules\Identity\Services;

use App\Models\User;
use App\Modules\Identity\Notifications\VerifyAccountEmail;
use App\Modules\Identity\Notifications\ResetAccountPassword;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountLifecycleService
{
    public function __construct(
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents,
        private readonly TwoFactorAuthenticationService $twoFactor,
        private readonly RecoveryCodeService $recoveryCodes
    ) {}

    public function sendVerificationEmail(User $user): void
    {
        if (
            $user->status !== 'pending' ||
            $user->email_verified_at !== null
        ) {
            return;
        }

        $key = 'auth:verify-email:' . $user->getKey();

        if (RateLimiter::tooManyAttempts($key, 1)) {
            return;
        }

        RateLimiter::hit($key, 60);

        try {
            $user->notify(
                new VerifyAccountEmail()
            );
        } catch (\Throwable $exception) {
            RateLimiter::clear($key);

            report($exception);
        }
    }

    public function resendVerification(string $email): void
    {
        $user = User::query()
            ->where('email', $email)
            ->first();

        if ($user) {
            $this->sendVerificationEmail($user);
        }
    }

    public function verifyEmail(
        Request $request,
        string $publicId,
        string $hash
    ): void {
        DB::transaction(function () use (
            $request,
            $publicId,
            $hash
        ) {
            $user = User::query()
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!hash_equals(
                sha1($user->email),
                $hash
            )) {
                abort(403, 'Invalid verification link.');
            }

            if ($user->status === 'suspended') {
                abort(403, 'Account unavailable.');
            }

            if (
                $user->email_verified_at !== null &&
                $user->status === 'active'
            ) {
                return;
            }

            if ($user->status !== 'pending') {
                abort(403, 'Account unavailable.');
            }

            // Email activation is separate from business approval.
            $customerExists = DB::table('customers')
                ->where('user_id', $user->getKey())
                ->where('customer_type', 'individual')
                ->where('status', 'active')
                ->exists();

            if (!AccountActivationPolicy::allows(
                $user->getRoleNames()->all(),
                $customerExists,
                $user->isBusinessAccount()
            )) {
                abort(403, 'Account activation unavailable.');
            }

            $user->forceFill([
                'email_verified_at' => now(),
                'status' => 'active',
            ])->save();

            $this->sessionSecurity
                ->incrementVersion($user);

            $this->securityEvents->record(
                $request,
                'auth.email.verified',
                'info',
                'success',
                $user
            );
        }, 3);
    }

    public function forgotPassword(string $email): void
    {
        $key = 'auth:password-reset:' . hash(
            'sha256',
            $email
        );

        Cache::lock($key . ':lock', 60)
            ->block(5, function () use ($email) {

                $user = User::query()
                    ->where('email', $email)
                    ->first();

                if (
                    !$user ||
                    !$user->isActive() ||
                    !$user->email_verified_at
                ) {
                    return;
                }

                try {
                    Password::broker()->sendResetLink(
                        ['email' => $email],

                        function (User $user, string $token) {
                            $user->notify(
                                new ResetAccountPassword($token)
                            );
                        }
                    );
                } catch (\Throwable $exception) {
                    report($exception);
                }
            });
    }

    public function resetPassword(
        Request $request,
        array $data
    ): void {
        $key = 'auth:password-reset:' . hash(
            'sha256',
            $data['email']
        );

        Cache::lock($key . ':lock', 60)
            ->block(5, function () use ($request, $data) {

                DB::transaction(function () use (
                    $request,
                    $data
                ) {
                    $user = User::query()
                        ->where('email', $data['email'])
                        ->lockForUpdate()
                        ->first();

                    if (
                        !$user ||
                        !$user->isActive() ||
                        !$user->email_verified_at
                    ) {
                        $this->invalidResetToken();
                    }

                    $broker = Password::broker();

                    if (!$broker->tokenExists(
                        $user,
                        $data['token']
                    )) {
                        $this->invalidResetToken();
                    }

                    $this->updatePassword(
                        $user,
                        $data['password']
                    );

                    $broker->deleteToken($user);

                    $this->securityEvents->record(
                        $request,
                        'auth.password.reset',
                        'medium',
                        'success',
                        $user
                    );
                }, 3);
            });

        $request->session()->invalidate();

        $request->session()->regenerateToken();
    }

    public function changePassword(
        Request $request,
        User $user,
        array $data
    ): void {
        $key = 'auth:password-change:' . $user->getKey();

        Cache::lock($key . ':lock', 60)
            ->block(5, function () use (
                $request,
                $user,
                $data,
                $key
            ) {
                if (RateLimiter::tooManyAttempts($key, 5)) {
                    throw ValidationException::withMessages([
                        'password' => 'Too many attempts.',
                    ])->status(429);
                }

                try {
                    DB::transaction(function () use (
                        $request,
                        $user,
                        $data
                    ) {
                        $user = User::query()
                            ->whereKey($user->getKey())
                            ->lockForUpdate()
                            ->firstOrFail();

                        if (
                            !$user->isActive() ||
                            !$this->sessionSecurity
                                ->isValid($request, $user) ||
                            !Hash::check(
                                $data['current_password'],
                                $user->password
                            )
                        ) {
                            throw ValidationException::withMessages([
                                'current_password' =>
                                    'Invalid credentials.',
                            ]);
                        }

                        $security = $user->securitySetting()
                            ->lockForUpdate()
                            ->first();

                        if ($security?->hasTwoFactorEnabled()) {

                            $valid = !empty($data['recovery_code'])

                                ? $this->recoveryCodes->consume(
                                    $user,
                                    $data['recovery_code']
                                )

                                : $this->twoFactor->verifyForLogin(
                                    $user,
                                    $data['code'] ?? ''
                                );

                            if (!$valid) {
                                throw ValidationException::withMessages([
                                    'code' =>
                                        'Invalid authentication code.',
                                ]);
                            }
                        }

                        $this->updatePassword(
                            $user,
                            $data['password']
                        );

                        Password::broker()->deleteToken($user);

                        $this->securityEvents->record(
                            $request,
                            'auth.password.changed',
                            'medium',
                            'success',
                            $user
                        );
                    }, 3);

                    RateLimiter::clear($key);

                } catch (ValidationException $exception) {

                    RateLimiter::hit($key, 300);

                    $this->securityEvents->record(
                        $request,
                        'auth.password.change_failed',
                        'medium',
                        'failed',
                        $user
                    );

                    throw $exception;
                }
            });

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();
    }

    private function updatePassword(
        User $user,
        string $password
    ): void {
        $user->forceFill([
            'password' => Hash::make($password),
            'remember_token' => Str::random(60),
        ])->save();

        $this->sessionSecurity
            ->incrementVersion($user);

        $security = $user->securitySetting()
            ->lockForUpdate()
            ->firstOrFail();

        $security->forceFill([
            'password_changed_at' => now(),
        ])->save();

        // Invalidate existing Sanctum personal access tokens.
        $user->tokens()->delete();
    }

    private function invalidResetToken(): never
    {
        throw ValidationException::withMessages([
            'token' =>
                'The password reset token is invalid or expired.',
        ]);
    }
}