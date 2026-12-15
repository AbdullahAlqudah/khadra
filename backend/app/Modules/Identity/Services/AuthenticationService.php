<?php

namespace App\Modules\Identity\Services;

use App\Models\User;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthenticationService
{
    public function __construct(
        private readonly PendingAuthenticationService $pending,
        private readonly SecurityEventService $securityEvents,
        private readonly SessionSecurityService $sessionSecurity
    ) {}

    public function login(
        Request $request,
        array $credentials
    ): array {
        $this->pending->clear($request);

        $email = Str::lower(trim($credentials['email']));

        $accountKey = 'auth:login:account:' . hash(
            'sha256',
            $email
        );

        $ipKey = 'auth:login:ip:' . hash(
            'sha256',
            $request->ip() ?? 'unknown'
        );

        return Cache::lock($accountKey . ':lock', 60)
            ->block(5, function () use (
                $request,
                $credentials,
                $email,
                $accountKey,
                $ipKey
            ) {
                if (
                    RateLimiter::tooManyAttempts($accountKey, 5) ||
                    RateLimiter::tooManyAttempts($ipKey, 30)
                ) {
                    $this->securityEvents->record(
                        $request,
                        'auth.login.throttled',
                        'medium',
                        'blocked'
                    );

                    throw ValidationException::withMessages([
                        'email' => 'Too many login attempts.',
                    ])->status(429);
                }

                $user = User::query()
                    ->where('email', $email)
                    ->first();

                $passwordHash = $user?->password
                    ?? $this->dummyPasswordHash();

                $passwordValid = Hash::check(
                    $credentials['password'],
                    $passwordHash
                );

                if (
                    !$user ||
                    !$passwordValid ||
                    !$user->isActive()
                ) {
                    $this->rejectLogin(
                        $request,
                        $accountKey,
                        $ipKey,
                        $user
                    );
                }

                $result = DB::transaction(function () use (
                    $credentials,
                    $user
                ) {
                    $currentUser = User::query()
                        ->whereKey($user->getKey())
                        ->lockForUpdate()
                        ->first();

                    if (
                        !$currentUser ||
                        !$currentUser->isActive() ||
                        !Hash::check(
                            $credentials['password'],
                            $currentUser->password
                        )
                    ) {
                        return null;
                    }

                    if (Hash::needsRehash($currentUser->password)) {
                        $currentUser->forceFill([
                            'password' => Hash::make(
                                $credentials['password']
                            ),
                        ])->save();
                    }

                    $security = $currentUser
                        ->securitySetting()
                        ->lockForUpdate()
                        ->first();

                    if (
                        $security?->two_factor_confirmed_at !== null &&
                        !$security->hasTwoFactorEnabled()
                    ) {
                        return null;
                    }

                    return [
                        'user' => $currentUser,

                        'two_factor_required' =>
                            $security?->hasTwoFactorEnabled()
                            ?? false,

                        'fingerprint' =>
                            $this->sessionSecurity->fingerprint(
                                $currentUser
                            ),
                    ];
                }, 3);

                if (!$result) {
                    $this->rejectLogin(
                        $request,
                        $accountKey,
                        $ipKey,
                        $user
                    );
                }

                $user = $result['user']->fresh();

                if (
                    !$user ||
                    !$user->isActive() ||
                    !hash_equals(
                        $result['fingerprint'],
                        $this->sessionSecurity->fingerprint($user)
                    )
                ) {
                    $this->rejectLogin(
                        $request,
                        $accountKey,
                        $ipKey,
                        $user
                    );
                }

                if ($result['two_factor_required']) {
                    $this->pending->start(
                        $request,
                        $user
                    );

                    RateLimiter::clear($accountKey);

                    return [
                        'two_factor_required' => true,
                        'user' => null,
                    ];
                }

                $this->completeLogin(
                    $request,
                    $user,
                    $result['fingerprint']
                );

                RateLimiter::clear($accountKey);

                return [
                    'two_factor_required' => false,
                    'user' => $user,
                ];
            });
    }

    public function completeLogin(
        Request $request,
        User $user,
        ?string $expectedFingerprint = null
    ): void {
        $expectedFingerprint ??=
            $this->sessionSecurity->fingerprint($user);

        $currentUser = DB::transaction(function () use (
            $request,
            $user,
            $expectedFingerprint
        ) {
            $currentUser = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->first();

            if (
                !$currentUser ||
                !$currentUser->isActive() ||
                !hash_equals(
                    $expectedFingerprint,
                    $this->sessionSecurity->fingerprint($currentUser)
                )
            ) {
                throw ValidationException::withMessages([
                    'email' => __('auth.failed'),
                ]);
            }

            $currentUser->forceFill([
                'last_login_at' => now(),
            ])->save();

            $this->securityEvents->record(
                $request,
                'auth.login.success',
                'info',
                'success',
                $currentUser
            );

            return $currentUser;
        });

        $this->pending->clear($request);

        Auth::guard('web')->login(
            $currentUser,
            false
        );

        $request->session()->regenerate(true);

        $request->session()->regenerateToken();

        $request->session()->put(
            'auth.security_fingerprint',
            $expectedFingerprint
        );
    }

    public function logout(Request $request): void
    {
        $user = Auth::guard('web')->user();

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        if ($user) {
            $this->securityEvents->record(
                $request,
                'auth.logout',
                'info',
                'success',
                $user
            );
        }
    }

    private function dummyPasswordHash(): string
    {
        return Cache::remember(
            'auth:dummy-password-hash:' . hash(
                'sha256',
                json_encode(config('hashing'))
            ),
            now()->addDay(),
            fn () => Hash::make(
                Str::random(48)
            )
        );
    }

    private function rejectLogin(
        Request $request,
        string $accountKey,
        string $ipKey,
        ?User $user
    ): never {
        RateLimiter::hit($accountKey, 60);

        RateLimiter::hit($ipKey, 60);

        $this->securityEvents->record(
            $request,
            'auth.login.failed',
            'low',
            'failed',
            $user
        );

        throw ValidationException::withMessages([
            'email' => __('auth.failed'),
        ]);
    }
}