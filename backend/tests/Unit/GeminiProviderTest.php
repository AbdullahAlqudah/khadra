<?php

namespace Tests\Unit;

use App\Modules\ArtificialIntelligence\Providers\GeminiProvider;
use App\Modules\ArtificialIntelligence\Services\AiProviderManager;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Tests\TestCase;

class GeminiProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        config([
            'khadra-ai.enabled' => true,
            'khadra-ai.provider' => 'gemini',
            'khadra-ai.gemini_api_key' => 'test-only-key',
            'khadra-ai.gemini_model' => 'test-gemini-model',
            'khadra-ai.images_enabled' => false,
        ]);
    }

    private function messages(): array
    {
        return [
            [
                'role' => 'user',
                'content' => 'How do tomatoes grow?',
            ],
        ];
    }

    public function test_provider_requires_api_key(): void
    {
        config(['khadra-ai.gemini_api_key' => null]);

        $this->assertFalse((new GeminiProvider())->available());
    }

    public function test_provider_requires_valid_model(): void
    {
        config(['khadra-ai.gemini_model' => '../invalid']);

        $this->assertFalse((new GeminiProvider())->available());
    }

    public function test_manager_resolves_gemini(): void
    {
        $this->assertInstanceOf(
            GeminiProvider::class,
            app(AiProviderManager::class)->resolve()
        );
    }

    public function test_disabled_configuration_is_preserved(): void
    {
        config(['khadra-ai.enabled' => false]);

        $this->assertFalse(
            app(AiProviderManager::class)->resolve()->available()
        );
    }

    public function test_image_processing_is_disabled_by_default(): void
    {
        $this->assertFalse(
            (new GeminiProvider())->supportsImages()
        );
    }

    public function test_image_capability_can_be_enabled(): void
    {
        config(['khadra-ai.images_enabled' => true]);

        $this->assertTrue(
            (new GeminiProvider())->supportsImages()
        );
    }

    public function test_successful_chat_response(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'finishReason' => 'STOP',
                        'content' => [
                            'parts' => [
                                ['text' => 'Test agricultural answer.'],
                            ],
                        ],
                    ],
                ],
            ]),
        ]);

        $result = (new GeminiProvider())->chat(
            $this->messages(),
            [],
            'en'
        );

        $this->assertSame('gemini', $result['provider']);
        $this->assertSame('test-gemini-model', $result['model']);
        $this->assertSame(
            'Test agricultural answer.',
            $result['content']
        );

        Http::assertSentCount(1);

        Http::assertSent(fn ($request) =>
            $request->hasHeader('x-goog-api-key', 'test-only-key')
            && !str_contains($request->url(), 'test-only-key')
        );
    }

    public function test_provider_rejects_incomplete_response(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    ['finishReason' => 'MAX_TOKENS'],
                ],
            ]),
        ]);

        $this->expectException(
            ServiceUnavailableHttpException::class
        );

        (new GeminiProvider())->chat($this->messages(), [], 'en');
    }

    public function test_provider_rejects_empty_response(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [],
            ]),
        ]);

        $this->expectException(
            ServiceUnavailableHttpException::class
        );

        (new GeminiProvider())->chat($this->messages(), [], 'en');
    }

    public function test_provider_handles_rate_limit(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' =>
                Http::response([], 429),
        ]);

        $this->expectException(
            ServiceUnavailableHttpException::class
        );

        (new GeminiProvider())->chat($this->messages(), [], 'en');
    }
}