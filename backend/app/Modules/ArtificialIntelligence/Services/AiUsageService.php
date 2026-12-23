<?php

namespace App\Modules\ArtificialIntelligence\Services;

use Illuminate\Support\Facades\DB;

class AiUsageService
{
    public function record(
        int $userId,
        string $operation,
        string $status,
        ?string $errorCode = null,
        array $response = []
    ): void {
        $provider = $response['provider'] ?? null;
        $model = $response['model'] ?? null;
        $tokens = $response['usage'] ?? [];
        DB::table('ai_usage_logs')->insert([
            'user_id' => $userId,
            'operation' => $operation,
            'status' => $status,
            'error_code' => $errorCode,
            'provider' => is_string($provider) && in_array($provider, ['openai', 'gemini'], true) ? $provider : null,
            'model' => is_string($model) && mb_strlen($model) <= 100 ? $model : null,
            'input_tokens' => $this->tokenCount($tokens['input'] ?? null),
            'output_tokens' => $this->tokenCount($tokens['output'] ?? null),
            'created_at' => now(),
        ]);
    }

    private function tokenCount(mixed $value): ?int
    {
        return is_int($value) && $value >= 0 && $value <= 10000000 ? $value : null;
    }

    public function overview(): array
    {
        return [
            'conversations' => DB::table('ai_conversations')->count(),
            'messages' => DB::table('ai_messages')->count(),
            'diagnoses' => DB::table('ai_plant_diagnoses')->count(),
            'diagnosis_statuses' => DB::table('ai_plant_diagnoses')
                ->selectRaw('status, COUNT(*) as total')->groupBy('status')->get(),
            'operations' => DB::table('ai_usage_logs')
                ->where('created_at', '>=', now()->subDays(30))
                ->selectRaw('operation, status, COUNT(*) as total')
                ->groupBy('operation', 'status')->get(),
            'request_budget' => app(AiBudgetService::class)->platform(),
            'reported_usage' => DB::table('ai_usage_logs')
                ->where('created_at', '>=', now()->subDays(30))->where('status', 'completed')
                ->whereNotNull('provider')
                ->selectRaw('provider, operation, COUNT(*) as completed, COUNT(input_tokens) as input_reports, COUNT(output_tokens) as output_reports, SUM(input_tokens) as input_tokens, SUM(output_tokens) as output_tokens')
                ->groupBy('provider', 'operation')->get(),
        ];
    }
}