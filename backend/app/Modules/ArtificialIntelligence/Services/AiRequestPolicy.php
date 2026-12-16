<?php

namespace App\Modules\ArtificialIntelligence\Services;

final class AiRequestPolicy
{
    public function validMessage(string $message): bool
    {
        return trim($message) !== ''
            && mb_strlen($message) <= 4000
            && !str_contains($message, "\0");
    }

    public function validLanguage(string $language): bool
    {
        return in_array($language, ['ar', 'en'], true);
    }

    public function validOperation(string $operation): bool
    {
        return in_array($operation, [
            'chat',
            'plant_identification',
            'plant_diagnosis',
            'garden_advice',
        ], true);
    }

    public function permits(
        int $used,
        ?int $limit,
        int $requested = 1
    ): bool {
        if ($used < 0 || $requested <= 0) {
            return false;
        }

        if ($limit === null) {
            return true;
        }

        return $limit >= 0
            && $used <= $limit
            && $requested <= $limit - $used;
    }

    public function validImage(
        string $bytes,
        string $mime
    ): bool {
        if (
            $bytes === ''
            || strlen($bytes) > 5 * 1024 * 1024
            || !in_array($mime, [
                'image/jpeg',
                'image/png',
                'image/webp',
            ], true)
        ) {
            return false;
        }

        set_error_handler(static fn (): bool => true, E_WARNING | E_NOTICE);

        try {
            $image = getimagesizefromstring($bytes);
        } finally {
            restore_error_handler();
        }

        return is_array($image)
            && ($image['mime'] ?? null) === $mime
            && $image[0] > 0
            && $image[1] > 0
            && $image[0] <= 4096
            && $image[1] <= 4096;
    }
}