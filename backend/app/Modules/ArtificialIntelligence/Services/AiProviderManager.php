<?php

namespace App\Modules\ArtificialIntelligence\Services;

use App\Modules\ArtificialIntelligence\Contracts\AiProvider;
use App\Modules\ArtificialIntelligence\Providers\DisabledAiProvider;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class AiProviderManager
{
    public function resolve(): AiProvider
    {
        if (!config('khadra-ai.enabled')) {
            return new DisabledAiProvider();
        }

        return match (config('khadra-ai.provider')) {
            'disabled' => new DisabledAiProvider(),
            'gemini' => new \App\Modules\ArtificialIntelligence\Providers\GeminiProvider(),
            'openai' => new \App\Modules\ArtificialIntelligence\Providers\OpenAiProvider(),

            default => throw new ServiceUnavailableHttpException(
                null,
                'Configured AI provider is not installed.'
            ),
        };
    }

    public function status(): array
    {
        $provider = $this->resolve();

        return [
            'available' => $provider->available(),
            'supports_images' => $provider->supportsImages(),
        ];
    }
}