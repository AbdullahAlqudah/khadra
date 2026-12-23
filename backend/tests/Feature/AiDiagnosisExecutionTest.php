<?php

namespace Tests\Feature;

use App\Modules\ArtificialIntelligence\Services\AiDiagnosisAnalysisService;
use App\Modules\ArtificialIntelligence\Services\AiDiagnosisResult;
use App\Modules\ArtificialIntelligence\Services\PlantDiagnosisService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Tests\Support\CreatesAuthenticationTestData;
use Tests\TestCase;

class AiDiagnosisExecutionTest extends TestCase
{
    use CreatesAuthenticationTestData;
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('khadra_ai_private');
        Http::preventStrayRequests();
        config([
            'khadra-ai.enabled' => true,
            'khadra-ai.provider' => 'openai',
            'khadra-ai.api_key' => 'test-only-key',
            'khadra-ai.model' => 'test-vision',
            'khadra-ai.images_enabled' => true,
        ]);
    }

    private function diagnosis(int $user)
    {
        return app(PlantDiagnosisService::class)->create($user, [
            'image' => UploadedFile::fake()->image('plant.png', 600, 400),
            'symptoms' => 'Leaves look yellow',
            'language' => 'en',
        ]);
    }

    private function validResult(): array
    {
        return [
            'assessment' => 'possible_issue',
            'observations' => ['Yellow areas are visible.'],
            'possible_causes' => ['Possible water stress.'],
            'next_steps' => ['Check soil moisture.'],
            'missing_information' => ['Recent watering history.'],
        ];
    }

    private function fakeSuccess(): void
    {
        Http::fake(['api.openai.com/*' => Http::response([
            'choices' => [['message' => ['content' => json_encode($this->validResult())], 'finish_reason' => 'stop']],
        ])]);
    }

    private function analyze(int $user, string $diagnosis)
    {
        return app(AiDiagnosisAnalysisService::class)->analyze($user, $diagnosis, 'openai', AiDiagnosisResult::CONSENT_VERSION);
    }

    public function test_upload_is_private_and_completed_analysis_is_idempotent(): void
    {
        $user = $this->createAuthenticationUser();
        $row = $this->diagnosis($user->id);
        $this->assertSame('awaiting_provider', $row->status);
        $this->assertSame('image/jpeg', $row->image_mime);
        $this->assertArrayNotHasKey('image_path', $row->toArray());
        Storage::disk('khadra_ai_private')->assertExists($row->image_path);
        Http::assertNothingSent();
        $this->fakeSuccess();

        $first = $this->analyze($user->id, $row->public_id);
        $second = $this->analyze($user->id, $row->public_id);
        $this->assertSame('completed', $first->status);
        $this->assertSame('possible_issue', $first->result['assessment']);
        $this->assertTrue($first->result['preliminary']);
        $this->assertTrue($first->requires_expert);
        $this->assertSame($first->result, $second->result);
        $this->assertSame(1, (int) $second->attempts_count);
        $this->assertDatabaseHas('ai_diagnosis_attempts', [
            'ai_plant_diagnosis_id' => $row->id, 'status' => 'completed', 'consent_version' => AiDiagnosisResult::CONSENT_VERSION,
        ]);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_contains(json_encode($request->data(), JSON_UNESCAPED_SLASHES), 'data:image/jpeg;base64,'));
    }

    public function test_authenticated_endpoint_requires_consent_and_returns_owned_history(): void
    {
        $user = $this->createAuthenticationUser();
        $row = $this->diagnosis($user->id);
        $this->configureAuthenticationRequests();
        $this->postJson('/api/v1/auth/login', $this->loginCredentials($user))->assertOk();
        $this->actingAs($user->fresh(), 'web');
        $base = '/api/v1/ai/diagnoses/'.$row->public_id;
        $payload = [
            'confirmed_provider' => 'openai',
            'consent_version' => AiDiagnosisResult::CONSENT_VERSION,
        ];
        $this->postJson($base.'/analyze', $payload)->assertUnprocessable()->assertJsonValidationErrors('consent');
        $this->assertDatabaseMissing('ai_diagnosis_attempts', ['ai_plant_diagnosis_id' => $row->id]);
        $this->fakeSuccess();
        $this->postJson($base.'/analyze', $payload + ['consent' => true])
            ->assertOk()->assertJsonPath('data.status', 'completed');
        $this->getJson($base.'/attempts')->assertOk()->assertJsonPath('data.0.status', 'completed');
        // Reads must not consume the narrower analysis budget, and retrying a completed
        // request may return the existing result but must not call the provider again.
        $this->postJson($base.'/analyze', $payload + ['consent' => true])
            ->assertOk()->assertJsonPath('data.status', 'completed');
        $this->postJson($base.'/analyze', $payload + ['consent' => true])
            ->assertStatus(429)->assertHeader('Retry-After');
        $this->getJson($base.'/attempts')->assertOk()->assertJsonCount(1, 'data');
        Http::assertSentCount(1);
    }

    public function test_wrong_consent_and_unconfigured_provider_do_not_send_images(): void
    {
        $user = $this->createAuthenticationUser();
        $row = $this->diagnosis($user->id);
        $service = app(AiDiagnosisAnalysisService::class);
        try {
            $service->analyze($user->id, $row->public_id, 'gemini', AiDiagnosisResult::CONSENT_VERSION);
            $this->fail('Provider change not blocked');
        } catch (HttpException $error) {
            $this->assertSame(409, $error->getStatusCode());
        }
        config(['khadra-ai.images_enabled' => false]);
        try {
            $this->analyze($user->id, $row->public_id);
            $this->fail('Unavailable provider accepted');
        } catch (HttpException $error) {
            $this->assertSame(503, $error->getStatusCode());
        }
        Http::assertNothingSent();
        $this->assertDatabaseMissing('ai_diagnosis_attempts', ['ai_plant_diagnosis_id' => $row->id]);
    }

    public function test_invalid_provider_output_can_retry_but_attempts_are_bounded(): void
    {
        $user = $this->createAuthenticationUser();
        $row = $this->diagnosis($user->id);
        Http::fake(['api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => 'Not a structured result']]]])]);
        for ($i = 0; $i < 3; $i++) {
            try {
                $this->analyze($user->id, $row->public_id);
                $this->fail('Invalid output accepted');
            } catch (ServiceUnavailableHttpException) {
                $this->assertSame('analysis_failed', $row->fresh()->status);
                $this->assertNull($row->fresh()->result);
            }
        }
        try {
            $this->analyze($user->id, $row->public_id);
            $this->fail('Fourth attempt accepted');
        } catch (HttpException $error) {
            $this->assertSame(429, $error->getStatusCode());
        }
        Http::assertSentCount(3);
    }

    public function test_cross_user_and_guest_requests_are_rejected(): void
    {
        $user = $this->createAuthenticationUser();
        $other = $this->createAuthenticationUser();
        $row = $this->diagnosis($user->id);
        $base = '/api/v1/ai/diagnoses/'.$row->public_id;
        $this->getJson($base.'/attempts')->assertUnauthorized();
        $this->postJson($base.'/analyze', [])->assertUnauthorized();
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->analyze($other->id, $row->public_id);
    }

    public function test_active_attempt_is_not_replayed_and_stale_attempt_can_be_recovered(): void
    {
        $user = $this->createAuthenticationUser();
        $row = $this->diagnosis($user->id);
        $row->update(['status' => 'processing']);
        $id = DB::table('ai_diagnosis_attempts')->insertGetId([
            'ai_plant_diagnosis_id' => $row->id, 'attempt_no' => 1, 'provider' => 'openai',
            'model' => 'test-vision', 'consent_version' => AiDiagnosisResult::CONSENT_VERSION,
            'status' => 'running', 'started_at' => now(),
        ]);

        try {
            $this->analyze($user->id, $row->public_id);
            $this->fail('Concurrent attempt accepted');
        } catch (HttpException $error) {
            $this->assertSame(409, $error->getStatusCode());
        }
        Http::assertNothingSent();

        DB::table('ai_diagnosis_attempts')->where('id', $id)->update(['started_at' => now()->subMinutes(4)]);
        $this->fakeSuccess();
        $this->assertSame('completed', $this->analyze($user->id, $row->public_id)->status);
        $this->assertDatabaseHas('ai_diagnosis_attempts', ['id' => $id, 'status' => 'failed', 'error_code' => 'attempt_expired']);
        Http::assertSentCount(1);
    }

    public function test_user_daily_quota_spans_different_diagnoses(): void
    {
        $user = $this->createAuthenticationUser();
        $first = $this->diagnosis($user->id);
        $second = $this->diagnosis($user->id);
        $third = $this->diagnosis($user->id);
        foreach ([$first, $second] as $index => $row) {
            for ($i = 1; $i <= ($index === 0 ? 3 : 2); $i++) {
                DB::table('ai_diagnosis_attempts')->insert([
                    'ai_plant_diagnosis_id' => $row->id, 'attempt_no' => $i, 'provider' => 'openai',
                    'model' => 'test-vision', 'consent_version' => AiDiagnosisResult::CONSENT_VERSION,
                    'status' => 'failed', 'started_at' => now(), 'finished_at' => now(),
                ]);
            }
        }
        try {
            $this->analyze($user->id, $third->public_id);
            $this->fail('Daily limit exceeded');
        } catch (HttpException $error) {
            $this->assertSame(429, $error->getStatusCode());
        }
        Http::assertNothingSent();
    }

    public function test_gemini_uses_the_same_validated_execution_workflow(): void
    {
        config([
            'khadra-ai.provider' => 'gemini',
            'khadra-ai.gemini_api_key' => 'test-only-key',
            'khadra-ai.gemini_model' => 'test-vision',
        ]);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode($this->validResult())]]]]],
        ])]);
        $user = $this->createAuthenticationUser();
        $row = $this->diagnosis($user->id);
        $result = app(AiDiagnosisAnalysisService::class)->analyze($user->id, $row->public_id, 'gemini', AiDiagnosisResult::CONSENT_VERSION);
        $this->assertSame('gemini', $result->provider);
        $this->assertSame('completed', $result->status);
        Http::assertSentCount(1);
    }
}
