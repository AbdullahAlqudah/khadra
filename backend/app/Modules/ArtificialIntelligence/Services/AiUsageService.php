<?php

namespace App\Modules\ArtificialIntelligence\Services;

use Illuminate\Support\Facades\DB;

class AiUsageService
{
    public function record(
        int $userId,
        string $operation,
        string $status,
        ?string $errorCode = null
    ): void {
        DB::table('ai_usage_logs')->insert([
            'user_id' => $userId,
            'operation' => $operation,
            'status' => $status,
            'error_code' => $errorCode,
            'created_at' => now(),
        ]);
    }

    public function overview(): array
    {
        return [
            'conversations' => DB::table('ai_conversations')->count(),
            'messages' => DB::table('ai_messages')->count(),
            'diagnoses' => DB::table('ai_plant_diagnoses')->count(),

            'diagnosis_statuses' => DB::table('ai_plant_diagnoses')
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->get(),

            'operations' => DB::table('ai_usage_logs')
                ->where('created_at', '>=', now()->subDays(30))
                ->selectRaw('operation, status, COUNT(*) as total')
                ->groupBy('operation', 'status')
                ->get(),
        ];
    }
}