<?php

namespace Tests\Feature;

use App\Modules\ArtificialIntelligence\Services\AiBudgetService;
use App\Modules\ArtificialIntelligence\Services\AiConversationService;
use App\Modules\ArtificialIntelligence\Services\AiDiagnosisAnalysisService;
use App\Modules\ArtificialIntelligence\Services\AiDiagnosisResult;
use App\Modules\ArtificialIntelligence\Services\PlantDiagnosisService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\CreatesAuthenticationTestData;
use Tests\TestCase;

class AiChatGovernanceTest extends TestCase
{
    use CreatesAuthenticationTestData, DatabaseTransactions;

    private array $fixtureAttempts = [];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config([
            'khadra-ai.enabled' => true, 'khadra-ai.provider' => 'openai',
            'khadra-ai.api_key' => 'test-only-key', 'khadra-ai.model' => 'test-chat',
            'khadra-ai.images_enabled' => true,
        ]);
    }

    protected function tearDown(): void
    {
        try {
            // DatabaseTransactions remains in place. Explicitly remove the
            // synthetic capacity fixtures before Laravel rolls back the test.
            // A prior recovery database may retain rows if transaction state
            // was disrupted. Never delete a real request or another test's row.
            foreach ($this->fixtureAttempts as $fixture) {
                DB::table('ai_chat_attempts')
                    ->where('id', $fixture['id'])
                    ->where('user_id', $fixture['user_id'])
                    ->where('request_key', $fixture['request_key'])
                    ->where('model', 'test-chat')
                    ->where('fingerprint', str_repeat('a', 64))
                    ->delete();
            }
        } finally {
            parent::tearDown();
        }
    }

    private function conversation(int $userId)
    {
        return app(AiConversationService::class)->create($userId, ['title' => 'Garden', 'language' => 'en']);
    }

    private function payload(array $override = []): array
    {
        return array_replace([
            'message' => 'How does basil grow?',
            'request_key' => (string) Str::uuid(),
            'consent' => true, 'confirmed_provider' => 'openai',
            'consent_version' => AiBudgetService::CHAT_CONSENT_VERSION,
        ], $override);
    }

    private function send(int $user, string $conversation, array $payload): array
    {
        return app(AiConversationService::class)->send($user, $conversation, $payload);
    }

    private function fakeSuccess(): void
    {
        Http::fake(['api.openai.com/*' => Http::response([
            'choices' => [['message' => ['content' => 'Check light and soil moisture.'], 'finish_reason' => 'stop']],
            'usage' => ['prompt_tokens' => 35, 'completion_tokens' => 12, 'total_tokens' => 47],
        ])]);
    }

    private function expectStatus(int $status, callable $action): void
    {
        try {
            $action();
            $this->fail('Expected HTTP '.$status);
        } catch (HttpException $exception) {
            $this->assertSame($status, $exception->getStatusCode());
        }
    }

    public function test_explicit_consent_and_provider_identity_are_required(): void
    {
        $user = $this->createAuthenticationUser();
        $conversation = $this->conversation($user->id);
        try {
            $this->send($user->id, $conversation->public_id, $this->payload(['consent' => false]));
            $this->fail('Consent required');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('consent', $exception->errors());
        }
        $this->expectStatus(409, fn () => $this->send($user->id, $conversation->public_id,
            $this->payload(['confirmed_provider' => 'gemini'])));
        Http::assertNothingSent();
        $this->assertDatabaseMissing('ai_chat_attempts', ['user_id' => $user->id]);
    }

    public function test_completed_request_replays_without_another_provider_call(): void
    {
        $user = $this->createAuthenticationUser();
        $conversation = $this->conversation($user->id);
        $this->fakeSuccess();
        $payload = $this->payload();
        $first = $this->send($user->id, $conversation->public_id, $payload);
        $second = $this->send($user->id, $conversation->public_id, $payload);
        $this->assertSame($first['assistant_message']->id, $second['assistant_message']->id);
        $this->assertSame(2, $conversation->messages()->count());
        $this->expectStatus(409, fn () => $this->send($user->id, $conversation->public_id,
            array_replace($payload, ['message' => 'Different request'])));
        $this->assertDatabaseHas('ai_usage_logs', [
            'user_id' => $user->id, 'operation' => 'chat', 'status' => 'completed',
            'provider' => 'openai', 'input_tokens' => 35, 'output_tokens' => 12,
        ]);
        Http::assertSentCount(1);
    }

    public function test_failed_request_consumes_quota_and_cannot_replay(): void
    {
        $user = $this->createAuthenticationUser();
        $conversation = $this->conversation($user->id);
        Http::fake(['api.openai.com/*' => Http::response([], 503)]);
        $payload = $this->payload();
        $this->expectStatus(503, fn () => $this->send($user->id, $conversation->public_id, $payload));
        $this->expectStatus(409, fn () => $this->send($user->id, $conversation->public_id, $payload));
        $this->assertSame(0, $conversation->messages()->count());
        $this->assertSame(1, app(AiBudgetService::class)->allowance($user->id)['chat']['used']);
        $this->assertDatabaseHas('ai_chat_attempts', ['user_id' => $user->id, 'status' => 'failed']);
        Http::assertSentCount(1);
    }

    public function test_daily_allowance_is_shared_across_conversations(): void
    {
        $user = $this->createAuthenticationUser();
        $first = $this->conversation($user->id);
        $second = $this->conversation($user->id);
        for ($i = 0; $i < AiBudgetService::FREE_CHAT_DAILY; $i++) {
            $this->insertAttempt($user->id, $first->id);
        }
        $allowance = app(AiBudgetService::class)->allowance($user->id);
        $this->assertTrue($allowance['platform_available']);
        $this->assertSame(0, $allowance['chat']['remaining']);
        $this->expectStatus(429, fn () => $this->send($user->id, $second->public_id, $this->payload()));
        Http::assertNothingSent();
    }

    private function insertAttempt(int $userId, int $conversationId): void
    {
        $requestKey = (string) Str::uuid();
        $id = DB::table('ai_chat_attempts')->insertGetId([
            'user_id' => $userId, 'ai_conversation_id' => $conversationId,
            'request_key' => $requestKey, 'fingerprint' => str_repeat('a', 64),
            'provider' => 'openai', 'model' => 'test-chat',
            'consent_version' => AiBudgetService::CHAT_CONSENT_VERSION,
            'status' => 'failed', 'started_at' => now(), 'finished_at' => now(),
        ]);
        $this->fixtureAttempts[] = ['id' => $id, 'user_id' => $userId, 'request_key' => $requestKey];
    }

    public function test_platform_cap_blocks_both_chat_and_diagnosis(): void
    {
        $user = $this->createAuthenticationUser();
        $other = $this->createAuthenticationUser();
        $source = $this->conversation($other->id);
        $target = $this->conversation($user->id);
        $budget = app(AiBudgetService::class);
        $baseline = $budget->platform();
        $this->assertSame(AiBudgetService::PLATFORM_DAILY, $baseline['limit']);
        $this->assertGreaterThan(0, $baseline['remaining'], 'Test database already has an exhausted platform budget.');
        $entitlements = app(\App\Modules\Subscriptions\Services\SubscriptionEntitlementService::class);
        $this->assertSame(AiBudgetService::PLATFORM_DAILY,
            (new AiBudgetService($entitlements, AiBudgetService::PLATFORM_DAILY + 1))->platform()['limit']);

        $testLimit = $baseline['chat_attempts'] + $baseline['diagnosis_attempts'] + 1;
        $budget = new AiBudgetService($entitlements, $testLimit);
        $this->app->instance(AiBudgetService::class, $budget);
        try {
            $this->assertSame(1, $budget->platform()['remaining']);
            $this->insertAttempt($other->id, $source->id);
            $this->assertSame(0, $budget->platform()['remaining']);
            $this->assertGreaterThan(0, $budget->allowance($user->id)['chat']['remaining']);
            $this->assertGreaterThan(0, $budget->allowance($user->id)['vision']['remaining']);
            $this->expectStatus(429, fn () => $this->send($user->id, $target->public_id, $this->payload()));
            Storage::fake('khadra_ai_private');
            $diagnosis = app(PlantDiagnosisService::class)->create($user->id, [
                'image' => UploadedFile::fake()->image('leaf.jpg', 400, 300),
                'symptoms' => 'Yellow leaf', 'language' => 'en',
            ]);
            $this->expectStatus(429, fn () => app(AiDiagnosisAnalysisService::class)
                ->analyze($user->id, $diagnosis->public_id, 'openai', AiDiagnosisResult::CONSENT_VERSION));
            $this->assertDatabaseMissing('ai_diagnosis_attempts', ['ai_plant_diagnosis_id' => $diagnosis->id]);
            Http::assertNothingSent();
        } finally {
            $this->app->forgetInstance(AiBudgetService::class);
        }
        $this->assertSame(AiBudgetService::PLATFORM_DAILY, app(AiBudgetService::class)->platform()['limit']);
    }

    public function test_stale_attempts_are_closed_without_duplicate_execution(): void
    {
        $user = $this->createAuthenticationUser();
        $conversation = $this->conversation($user->id);
        $this->insertAttempt($user->id, $conversation->id);
        DB::table('ai_chat_attempts')->where('user_id', $user->id)->update([
            'status' => 'running', 'started_at' => now()->subMinutes(4), 'finished_at' => null,
        ]);
        $this->fakeSuccess();
        $this->send($user->id, $conversation->public_id, $this->payload());
        $this->assertDatabaseHas('ai_chat_attempts', ['user_id' => $user->id, 'error_code' => 'attempt_expired']);
        $this->assertSame(2, $conversation->messages()->count());
        Http::assertSentCount(1);
    }

    public function test_active_free_feature_has_period_limit_without_paid_activation(): void
    {
        $user = $this->createAuthenticationUser();
        $conversation = $this->conversation($user->id);
        $currency = DB::table('currencies')->where('is_active', true)->first();
        $this->assertNotNull($currency);
        $planId = DB::table('subscription_plans')->insertGetId([
            'public_id' => (string) Str::ulid(), 'code' => 'AI-'.Str::ulid(),
            'name_ar' => 'Test', 'name_en' => 'Test', 'currency_id' => $currency->id,
            'price_minor' => 0, 'billing_interval' => 'monthly', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('user_subscriptions')->insert([
            'public_id' => (string) Str::ulid(), 'user_id' => $user->id,
            'subscription_plan_id' => $planId, 'price_minor' => 0,
            'currency' => $currency->code, 'currency_decimals' => $currency->decimal_places,
            'billing_interval' => 'monthly', 'features_snapshot' => json_encode([
                ['feature_code' => 'ai_chat', 'feature_limit' => 1],
            ]),
            'status' => 'active', 'request_key' => (string) Str::uuid(),
            'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(29),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->assertSame(1, app(AiBudgetService::class)->allowance($user->id)['chat']['remaining']);
        $this->insertAttempt($user->id, $conversation->id);
        $allowance = app(AiBudgetService::class)->allowance($user->id);
        $this->assertTrue($allowance['platform_available']);
        $this->assertSame(0, $allowance['chat']['remaining']);
        $this->expectStatus(429, fn () => $this->send($user->id, $conversation->public_id, $this->payload()));
        Http::assertNothingSent();
    }

    public function test_archived_conversation_cannot_start_new_request(): void
    {
        $user = $this->createAuthenticationUser();
        $conversation = $this->conversation($user->id);
        app(AiConversationService::class)->archive($user->id, $conversation->public_id);
        $this->expectStatus(409, fn () => $this->send($user->id, $conversation->public_id, $this->payload()));
        Http::assertNothingSent();
    }
}
