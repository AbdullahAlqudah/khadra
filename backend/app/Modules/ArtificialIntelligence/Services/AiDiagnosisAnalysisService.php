<?php

namespace App\Modules\ArtificialIntelligence\Services;

use App\Modules\Agriculture\Services\PublicEncyclopediaService;
use App\Modules\ArtificialIntelligence\Models\AiPlantDiagnosis;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class AiDiagnosisAnalysisService
{
    public const MAX_ATTEMPTS = 3;
    public const DAILY_LIMIT = 5;
    public const STALE_SECONDS = 180;

    public function __construct(
        private PlantDiagnosisService $diagnoses,
        private AiImageStorage $storage,
        private AiProviderManager $providers,
        private AiKnowledgeService $knowledge,
        private AiDiagnosisResult $results,
        private AiUsageService $usage,
    ) {}

    public function analyze(int $userId, string $publicId, string $confirmedProvider, string $consentVersion): AiPlantDiagnosis
    {
        $diagnosis = $this->diagnoses->find($userId, $publicId);
        if ($diagnosis->status === 'completed') {
            return $diagnosis;
        }

        $provider = $this->providers->resolve();
        $providerName = (string) config('khadra-ai.provider');
        abort_unless($provider->available() && $provider->supportsImages(), 503, 'Image analysis is not configured.');
        abort_unless(in_array($providerName, ['openai', 'gemini'], true)
            && $confirmedProvider === $providerName
            && $consentVersion === AiDiagnosisResult::CONSENT_VERSION,
            409, 'Provider or consent requirements changed. Refresh and confirm again.');

        $model = (string) config($providerName === 'gemini' ? 'khadra-ai.gemini_model' : 'khadra-ai.model');
        abort_unless($model !== '' && mb_strlen($model) <= 100, 503, 'Image model is not configured.');

        $bytes = $this->storage->forAnalysis($userId, $diagnosis->image_path);
        $context = $this->context($diagnosis);
        $reserved = $this->reserve($userId, $publicId, $providerName, $model);
        if (isset($reserved['completed'])) {
            return $this->diagnoses->find($userId, $publicId);
        }
        if (isset($reserved['denied'])) {
            abort(429, 'Diagnosis attempt limit reached. Please try later or seek an expert.');
        }

        $attempt = $reserved['attempt'];
        try {
            $response = $provider->diagnose($bytes, 'image/jpeg', $context['payload'], $diagnosis->language);
            if (($response['provider'] ?? null) !== $providerName || ($response['model'] ?? null) !== $model
                || !is_string($response['content'] ?? null)) {
                throw new ServiceUnavailableHttpException(null, 'Invalid analysis response.');
            }

            $result = $this->results->parse($response['content']);
            $result['knowledge_references'] = $context['references'];
            $result['preliminary'] = true;
            return $this->finish($userId, $publicId, $attempt, $result, $response);
        } catch (\Throwable $exception) {
            $this->failAttempt($userId, $publicId, $attempt);
            // Do not log provider exceptions or payloads containing images or credentials.
            throw new ServiceUnavailableHttpException(null, 'Image analysis could not be completed. Check the request history before retrying.');
        }
    }

    private function context(AiPlantDiagnosis $diagnosis): array
    {
        $species = $diagnosis->plant_species_id
            ? app(PublicEncyclopediaService::class)->speciesQuery()->where('p.id', $diagnosis->plant_species_id)->first()
            : null;
        $symptoms = mb_substr((string) $diagnosis->symptoms, 0, 2500);
        $query = $species ? $species->name_ar.' '.$species->name_en.' '.$species->scientific_name.' '.$symptoms : $symptoms;
        $related = array_slice($this->knowledge->retrieve($query), 0, 3);
        $references = [];
        $referenceData = [];
        foreach ($related as $plant) {
            $sources = array_slice($plant['sources'] ?? [], 0, 3);
            $referenceData[] = [
                'name' => mb_substr($plant['name_en'].' / '.$plant['name_ar'], 0, 180),
                'scientific_name' => mb_substr($plant['scientific_name'], 0, 100),
                'description' => mb_substr((string) $plant[$diagnosis->language === 'ar' ? 'description_ar' : 'description_en'], 0, 300),
            ];
            foreach ($sources as $source) {
                $references[] = [
                    'plant_slug' => $plant['slug'],
                    'title' => mb_substr((string) ($source['title'] ?? ''), 0, 220),
                ];
            }
        }

        return [
            'payload' => [
                'reported_symptoms' => $symptoms,
                'user_selected_species' => $species?->scientific_name,
                'related_verified_knowledge_not_diagnostic_evidence' => $referenceData,
            ],
            'references' => array_values(array_unique($references, SORT_REGULAR)),
        ];
    }

    private function reserve(int $userId, string $publicId, string $provider, string $model): array
    {
        return DB::transaction(function () use ($userId, $publicId, $provider, $model) {
            app(AiBudgetService::class)->lockAdmission();
            // Serialize admissions for this user, even from multiple tabs/workers.
            abort_unless(DB::table('users')->where('id', $userId)->lockForUpdate()->first(), 404);
            $diagnosis = AiPlantDiagnosis::where('user_id', $userId)->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
            if ($diagnosis->status === 'completed') {
                return ['completed' => true];
            }

            $attempts = DB::table('ai_diagnosis_attempts')->where('ai_plant_diagnosis_id', $diagnosis->id);
            $last = (clone $attempts)->orderByDesc('attempt_no')->lockForUpdate()->first();
            if ($diagnosis->status === 'processing') {
                abort_unless($last && $last->status === 'running', 409, 'Diagnosis requires review.');
                abort_if(Carbon::parse($last->started_at)->gt(now()->subSeconds(self::STALE_SECONDS)), 409, 'Analysis is already running.');
                DB::table('ai_diagnosis_attempts')->where('id', $last->id)->update([
                    'status' => 'failed', 'finished_at' => now(), 'error_code' => 'attempt_expired',
                ]);
                $diagnosis->update(['status' => 'analysis_failed']);
                $this->usage->record($userId, 'plant_diagnosis', 'failed', 'attempt_expired');
            }

            abort_unless(in_array($diagnosis->status, ['awaiting_provider', 'analysis_failed'], true), 409, 'Diagnosis cannot be analyzed in its current state.');
            $count = (int) ($last->attempt_no ?? 0);

            $daily = DB::table('ai_diagnosis_attempts as a')
                ->join('ai_plant_diagnoses as d', 'd.id', '=', 'a.ai_plant_diagnosis_id')
                ->where('d.user_id', $userId)
                ->where('a.started_at', '>=', now()->subDay())
                ->lockForUpdate()->get(['a.id'])->count();

            $policy = app(AiRequestPolicy::class);
            if (!$policy->permits($count, self::MAX_ATTEMPTS) || !$policy->permits($daily, self::DAILY_LIMIT)
                || !app(AiBudgetService::class)->permits($userId, 'vision')) {
                return ['denied' => true];
            }

            $id = DB::table('ai_diagnosis_attempts')->insertGetId([
                'ai_plant_diagnosis_id' => $diagnosis->id,
                'attempt_no' => $count + 1,
                'provider' => $provider,
                'model' => $model,
                'consent_version' => AiDiagnosisResult::CONSENT_VERSION,
                'status' => 'running',
                'started_at' => now(),
            ]);
            $diagnosis->update(['status' => 'processing', 'requires_expert' => true]);
            $this->usage->record($userId, 'plant_diagnosis', 'started');
            return ['attempt' => $id];
        }, 3);
    }

    private function finish(int $userId, string $publicId, int $attemptId, array $result, array $response): AiPlantDiagnosis
    {
        return DB::transaction(function () use ($userId, $publicId, $attemptId, $result, $response) {
            $diagnosis = AiPlantDiagnosis::where('user_id', $userId)->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
            $attempt = DB::table('ai_diagnosis_attempts')->where('id', $attemptId)
                ->where('ai_plant_diagnosis_id', $diagnosis->id)->lockForUpdate()->first();
            abort_unless($attempt && $attempt->status === 'running' && $diagnosis->status === 'processing', 409);
            DB::table('ai_diagnosis_attempts')->where('id', $attemptId)->update([
                'status' => 'completed', 'finished_at' => now(),
            ]);
            $diagnosis->update([
                'result' => $result, 'status' => 'completed', 'processed_at' => now(),
                'provider' => $attempt->provider, 'model' => $attempt->model, 'requires_expert' => true,
            ]);
            $this->usage->record($userId, 'plant_diagnosis', 'completed', null, $response);
            return $this->diagnoses->find($userId, $publicId);
        }, 3);
    }

    private function failAttempt(int $userId, string $publicId, int $attemptId): void
    {
        DB::transaction(function () use ($userId, $publicId, $attemptId) {
            $diagnosis = AiPlantDiagnosis::where('user_id', $userId)->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
            $updated = DB::table('ai_diagnosis_attempts')->where('id', $attemptId)
                ->where('ai_plant_diagnosis_id', $diagnosis->id)->where('status', 'running')
                ->update(['status' => 'failed', 'finished_at' => now(), 'error_code' => 'analysis_unavailable']);
            if ($updated && $diagnosis->status === 'processing') {
                $diagnosis->update(['status' => 'analysis_failed', 'requires_expert' => true]);
                $this->usage->record($userId, 'plant_diagnosis', 'failed', 'analysis_unavailable');
            }
        }, 3);
    }

    public function attempts(int $userId, string $publicId): array
    {
        $diagnosis = $this->diagnoses->find($userId, $publicId);
        return DB::table('ai_diagnosis_attempts')->where('ai_plant_diagnosis_id', $diagnosis->id)
            ->orderByDesc('attempt_no')
            ->get(['attempt_no', 'provider', 'status', 'started_at', 'finished_at', 'error_code'])->all();
    }

    public function overview(): array
    {
        return [
            'attempts_last_24h' => DB::table('ai_diagnosis_attempts')->where('started_at', '>=', now()->subDay())->count(),
            'statuses' => DB::table('ai_diagnosis_attempts')->selectRaw('status, COUNT(*) as total')->groupBy('status')->get(),
            'stale_running' => DB::table('ai_diagnosis_attempts')->where('status', 'running')
                ->where('started_at', '<=', now()->subSeconds(self::STALE_SECONDS))->count(),
            'daily_limit' => self::DAILY_LIMIT,
            'attempt_limit' => self::MAX_ATTEMPTS,
        ];
    }
}
