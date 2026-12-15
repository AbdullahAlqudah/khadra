<?php

namespace App\Modules\Identity\Services;

use App\Models\User;
use App\Modules\Identity\Models\UserSecuritySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SessionSecurityService
{
    private const SESSION_KEY = 'auth.security_fingerprint';

    public function fingerprint(User $user): string
    {
        $security = $user->securitySetting()->first();

        return hash_hmac(
            'sha256',
            json_encode([
                'user_id' => $user->getKey(),
                'password_hash' => $user->password,
                'security_version' => $security?->security_version ?? 1,
                'status' => $user->status,
            ], JSON_THROW_ON_ERROR),
            config('app.key')
        );
    }

    public function bind(
        Request $request,
        User $user
    ): void {
        $request->session()->put(
            self::SESSION_KEY,
            $this->fingerprint($user)
        );
    }

    public function isValid(
        Request $request,
        User $user
    ): bool {
        $stored = $request->session()->get(
            self::SESSION_KEY
        );

        return is_string($stored)
            && $user->isActive()
            && hash_equals(
                $stored,
                $this->fingerprint($user)
            );
    }

    public function incrementVersion(User $user): int
    {
        return DB::transaction(function () use ($user) {

            User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $security = UserSecuritySetting::query()
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();

            if (!$security) {
                $security = new UserSecuritySetting();

                $security->forceFill([
                    'user_id' => $user->getKey(),
                    'security_version' => 1,
                    'login_notifications' => true,
                ])->save();
            }

            $security->increment('security_version');

            return (int) $security->security_version;
        }, 3);
    }

    public function clear(Request $request): void
    {
        $request->session()->forget(
            self::SESSION_KEY
        );
    }
}