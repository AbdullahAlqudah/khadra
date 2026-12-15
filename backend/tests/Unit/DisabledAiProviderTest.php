<?php

namespace Tests\Unit;

use App\Modules\ArtificialIntelligence\Providers\DisabledAiProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class DisabledAiProviderTest extends TestCase
{
    public function test_provider_is_unavailable(): void
    {
        $provider = new DisabledAiProvider();

        $this->assertFalse($provider->available());
        $this->assertFalse($provider->supportsImages());
    }

    public function test_chat_does_not_generate_fake_response(): void
    {
        $this->expectException(
            ServiceUnavailableHttpException::class
        );

        (new DisabledAiProvider())->chat([], [], 'en');
    }

    public function test_diagnosis_does_not_generate_fake_result(): void
    {
        $this->expectException(
            ServiceUnavailableHttpException::class
        );

        (new DisabledAiProvider())->diagnose(
            '',
            'image/jpeg',
            [],
            'en'
        );
    }
}