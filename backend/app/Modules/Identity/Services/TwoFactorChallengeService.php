<?php

namespace App\Modules\Identity\Services;

use App\Models\User;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class TwoFactorChallengeService
{
    public function __construct(
        private readonly PendingAuthenticationService $pending,
        private readonly TwoFactorAuthenticationService $twoFactor,
        private readonly RecoveryCodeService $recoveryCodes,
        private readonly AuthenticationService $authentication,
        private readonly SecurityEventService $securityEvents
    ) {}

    public function challenge(
        Request $request,
        array $credentials
    ): User {
        $user = $this->pending->resolveUser($request);

        $key = 'auth:2fa:user:' . $user->getKey();

        return Cache::lock($key . ':lock', 60)
            ->block(5, function () use (
                $request,
                $credentials,
                $user,
                $key
            ) {
                if (RateLimiter::tooManyAttempts($key, 5)) {
                    $this->pending->clear($request);

                    $this->securityEvents->record(
                        $request,
                        'auth.2fa.throttled',
                        'medium',
                        'blocked',
                        $user
                    );

                    throw ValidationException::withMessages([
                        'code' => 'Too many authentication attempts.',
                    ])->status(429);
                }

                try {
                    $authenticatedUser = DB::transaction(
                        function () use (
                            $request,
                            $credentials,
                            $user
                        ) {
                            User::query()
                                ->whereKey($user->getKey())
                                ->lockForUpdate()
                                ->firstOrFail();

                            $user = $this->pending->resolveUser(
                                $request
                            );

                            $usingRecoveryCode = !empty(
                                $credentials['recovery_code']
                            );

                            $valid = $usingRecoveryCode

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

                            $this->securityEvents->record(
                                $request,

                                $usingRecoveryCode
                                    ? 'auth.2fa.recovery_used'
                                    : 'auth.2fa.success',

                                $usingRecoveryCode
                                    ? 'medium'
                                    : 'info',

                                'success',
                                $user
                            );

                            return $user;
                        },
                        3
                    );

                } catch (ValidationException $exception) {

                    RateLimiter::hit($key, 300);

                    $this->pending->recordFailedAttempt($request);

                    $this->securityEvents->record(
                        $request,
                        'auth.2fa.failed',
                        'medium',
                        'failed',
                        $user
                    );

                    throw $exception;
                }

                DB::transaction(function () use (
                    $request,
                    $authenticatedUser
                ) {
                    User::query()
                        ->whereKey($authenticatedUser->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();

                    $user = $this->pending->resolveUser($request);

                    $this->authentication->completeLogin(
                        $request,
                        $user
                    );
                });

                RateLimiter::clear($key);

                return $authenticatedUser;
            });
    }
}