<?php

namespace App\Modules\Identity\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PendingAuthenticationService
{
    private const SESSION_KEY = 'auth.pending_login';

    private const EXPIRATION_SECONDS = 300;

    private const MAX_ATTEMPTS = 5;

    public function start(
        Request $request,
        User $user
    ): void {
        $this->clear($request);

        $request->session()->regenerate(true);

        $request->session()->regenerateToken();

        $request->session()->put(
            self::SESSION_KEY,
            [
                'user_id' => $user->getKey(),

                'expires_at' =>
                    now()->timestamp + self::EXPIRATION_SECONDS,

                'attempts' => 0,

                'security_fingerprint' =>
                    $this->fingerprint($user),
            ]
        );
    }

    public function resolveUser(
        Request $request
    ): User {
        $pending = $request->session()->get(
            self::SESSION_KEY
        );

        if (
            !is_array($pending) ||
            !isset(
                $pending['user_id'],
                $pending['expires_at'],
                $pending['attempts'],
                $pending['security_fingerprint']
            ) ||
            $pending['expires_at'] <= now()->timestamp ||
            $pending['attempts'] >= self::MAX_ATTEMPTS
        ) {
            $this->reject($request);
        }

        $user = User::query()
            ->whereKey($pending['user_id'])
            ->first();

        if (!$user || !$user->isActive()) {
            $this->reject($request);
        }

        $security = $user->securitySetting()->first();

        if (!$security || !$security->hasTwoFactorEnabled()) {
            $this->reject($request);
        }

        if (!hash_equals(
            $pending['security_fingerprint'],
            $this->fingerprint($user)
        )) {
            $this->reject($request);
        }

        return $user;
    }

    public function recordFailedAttempt(
        Request $request
    ): void {
        $pending = $request->session()->get(
            self::SESSION_KEY
        );

        if (!is_array($pending)) {
            return;
        }

        $pending['attempts'] =
            ($pending['attempts'] ?? 0) + 1;

        if ($pending['attempts'] >= self::MAX_ATTEMPTS) {
            $this->clear($request);

            return;
        }

        $request->session()->put(
            self::SESSION_KEY,
            $pending
        );
    }

    public function clear(Request $request): void
    {
        $request->session()->forget(
            self::SESSION_KEY
        );
    }

    private function fingerprint(User $user): string
    {
        $security = $user->securitySetting()->first();

        return hash_hmac(
            'sha256',
            json_encode([
                'user_id' => $user->getKey(),

                'password_hash' => $user->password,

                'status' => $user->status,

                'security_version' =>
                    $security?->security_version ?? 1,

                'two_factor_secret' =>
                    $security?->getRawOriginal(
                        'two_factor_secret'
                    ),

                'two_factor_confirmed_at' =>
                    $security?->getRawOriginal(
                        'two_factor_confirmed_at'
                    ),

                'password_changed_at' =>
                    $security?->getRawOriginal(
                        'password_changed_at'
                    ),
            ], JSON_THROW_ON_ERROR),
            config('app.key')
        );
    }

    private function reject(Request $request): never
    {
        $this->clear($request);

        throw ValidationException::withMessages([
            'code' =>
                'Authentication challenge expired or invalid. Please log in again.',
        ]);
    }
}