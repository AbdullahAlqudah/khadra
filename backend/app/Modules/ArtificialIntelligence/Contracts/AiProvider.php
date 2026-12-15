<?php

namespace App\Modules\ArtificialIntelligence\Contracts;

interface AiProvider
{
    public function available(): bool;

    public function supportsImages(): bool;

    public function chat(
        array $messages,
        array $knowledge,
        string $language
    ): array;

    public function diagnose(
        string $imageBytes,
        string $mime,
        array $context,
        string $language
    ): array;
}