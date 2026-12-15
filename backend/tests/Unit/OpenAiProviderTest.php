<?php

namespace Tests\Unit;

use App\Modules\ArtificialIntelligence\Providers\OpenAiProvider;
use App\Modules\ArtificialIntelligence\Services\AiProviderManager;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Tests\TestCase;

class OpenAiProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        config([
            'khadra-ai.enabled' => true,
            'khadra-ai.provider' => 'openai',
            'khadra-ai.api_key' => 'test-only-key',
            'khadra-ai.model' => 'test-model',
            'khadra-ai.images_enabled' => false,
        ]);
    }

    public function test_provider_requires_credentials(): void
    {
        config(['khadra-ai.api_key' => null]);

        $this->assertFalse(
            (new OpenAiProvider())->available()
        );
    }

    public function test_disabled_provider_remains_disabled(): void
    {
        config(['khadra-ai.enabled' => false]);

        $this->assertFalse(
            app(AiProviderManager::class)->resolve()->available()
        );
    }

    public function test_manager_resolves_openai_provider(): void
    {
        $this->assertInstanceOf(
            OpenAiProvider::class,
            app(AiProviderManager::class)->resolve()
        );
    }

    public function test_images_are_disabled_by_default(): void
    {
        $this->assertFalse(
            (new OpenAiProvider())->supportsImages()
        );
    }

    public function test_chat_validates_and_returns_response(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => 'Test agricultural response.',
                        ],
                    ],
                ],
            ]),
        ]);

        $result = (new OpenAiProvider())->chat(
            [
                [
                    'role' => 'user',
                    'content' => 'How do plants grow?',
                ],
            ],
            [],
            'en'
        );

        $this->assertSame('openai', $result['provider']);
        $this->assertSame('test-model', $result['model']);
        $this->assertSame(
            'Test agricultural response.',
            $result['content']
        );

        Http::assertSentCount(1);
    }

    public function test_empty_provider_response_is_rejected(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => '']],
                ],
            ]),
        ]);

        $this->expectException(
            ServiceUnavailableHttpException::class
        );

        (new OpenAiProvider())->chat([], [], 'en');
    }

    public function test_provider_failure_is_handled(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([], 429),
        ]);

        $this->expectException(
            ServiceUnavailableHttpException::class
        );

        (new OpenAiProvider())->chat([], [], 'en');
    }
}