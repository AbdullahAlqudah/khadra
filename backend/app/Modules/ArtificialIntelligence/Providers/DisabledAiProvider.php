<?php

namespace App\Modules\ArtificialIntelligence\Providers;

use App\Modules\ArtificialIntelligence\Contracts\AiProvider;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class DisabledAiProvider implements AiProvider
{
    public function available(): bool
    {
        return false;
    }

    public function supportsImages(): bool
    {
        return false;
    }

    public function chat(
        array $messages,
        array $knowledge,
        string $language
    ): array {
        throw new ServiceUnavailableHttpException(
            null,
            'AI provider has not been configured.'
        );
    }

    public function diagnose(
        string $imageBytes,
        string $mime,
        array $context,
        string $language
    ): array {
        throw new ServiceUnavailableHttpException(
            null,
            'AI image provider has not been configured.'
        );
    }
}