<?php

namespace App\Modules\Identity\Services;

use App\Models\User;
use App\Modules\Identity\Models\UserSecuritySetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class RecoveryCodeService
{
    private const CODE_COUNT = 8;

    public function generate(): array
    {
        $codes = [];

        for ($i = 0; $i < self::CODE_COUNT; $i++) {

            $random = strtoupper(
                bin2hex(random_bytes(8))
            );

            $codes[] = implode(
                '-',
                str_split($random, 4)
            );
        }

        return $codes;
    }

    public function hashCodes(array $codes): array
    {
        return array_map(
            fn (string $code): string =>
                Hash::make($this->normalize($code)),
            $codes
        );
    }

    public function regenerate(User $user): array
    {
        $codes = $this->generate();

        $hashes = $this->hashCodes($codes);

        DB::transaction(function () use ($user, $hashes) {

            $security = UserSecuritySetting::query()
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();

            if (!$security || !$security->hasTwoFactorEnabled()) {
                throw new RuntimeException(
                    'Two-factor authentication is not enabled.'
                );
            }

            $security->forceFill([
                'two_factor_recovery_codes' => $hashes,
            ])->save();
        }, 3);

        return $codes;
    }

    public function consume(
        User $user,
        string $code
    ): bool {
        $normalized = $this->normalize($code);

        if (!preg_match('/^[A-F0-9]{16}$/D', $normalized)) {
            return false;
        }

        return DB::transaction(function () use ($user, $normalized) {

            $security = UserSecuritySetting::query()
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();

            if (!$security || !$security->hasTwoFactorEnabled()) {
                return false;
            }

            $hashes = $security->two_factor_recovery_codes ?? [];

            foreach ($hashes as $index => $hash) {

                if (Hash::check($normalized, $hash)) {

                    unset($hashes[$index]);

                    $security->forceFill([
                        'two_factor_recovery_codes' =>
                            array_values($hashes),
                    ])->save();

                    return true;
                }
            }

            return false;
        }, 3);
    }

    private function normalize(string $code): string
    {
        return strtoupper(
            str_replace('-', '', trim($code))
        );
    }
}