<?php

namespace App\Modules\ArtificialIntelligence\Services;

use App\Modules\Subscriptions\Services\SubscriptionEntitlementService;
use Illuminate\Support\Facades\DB;

final class AiBudgetService
{
    public const CHAT_CONSENT_VERSION = 'chat-v1';
    public const FREE_CHAT_DAILY = 10;
    public const ENTITLED_CHAT_DAILY = 20;
    public const VISION_DAILY = 5;
    public const PLATFORM_DAILY = 100;

    private readonly int $platformDailyLimit;

    public function __construct(
        private SubscriptionEntitlementService $entitlements,
        int $platformDailyLimit = self::PLATFORM_DAILY,
    ) {
        $this->platformDailyLimit = max(0, min(self::PLATFORM_DAILY, $platformDailyLimit));
    }

    // All outbound chat and diagnosis admissions acquire this lock before
    // locking any user or workflow row. Never hold it during provider I/O.
    public function lockAdmission(): void
    {
        abort_unless(DB::transactionLevel() > 0, 503, 'Admission transaction required.');
        abort_unless(DB::table('ai_admission_guard')->where('id', 1)->lockForUpdate()->first(), 503);
    }

    private function attempts(string $operation, $since, ?int $userId = null): int
    {
        if ($operation === 'chat') {
            $query = DB::table('ai_chat_attempts as a')->where('a.started_at', '>=', $since);
            if ($userId !== null) {
                $query->where('a.user_id', $userId);
            }
        } else {
            $query = DB::table('ai_diagnosis_attempts as a')
                ->join('ai_plant_diagnoses as d', 'd.id', '=', 'a.ai_plant_diagnosis_id')
                ->where('a.started_at', '>=', $since);
            if ($userId !== null) {
                $query->where('d.user_id', $userId);
            }
        }
        return $query->count();
    }

    public function platform(): array
    {
        $since = now()->subDay();
        $chat = $this->attempts('chat', $since);
        $vision = $this->attempts('vision', $since);
        return [
            'chat_attempts' => $chat,
            'diagnosis_attempts' => $vision,
            'limit' => $this->platformDailyLimit,
            'remaining' => max(0, $this->platformDailyLimit - $chat - $vision),
        ];
    }

    public function allowance(int $userId): array
    {
        $report = $this->entitlements->inspect($userId);
        $since = now()->subDay();
        $features = $report['features'];
        $operations = [
            'chat' => ['ai_chat', self::FREE_CHAT_DAILY, self::ENTITLED_CHAT_DAILY],
            'vision' => ['ai_plant_diagnosis', self::VISION_DAILY, self::VISION_DAILY],
        ];
        $result = [];
        foreach ($operations as $operation => [$feature, $free, $entitled]) {
            $has = $report['active'] && array_key_exists($feature, $features);
            $limit = $has ? $entitled : $free;
            $used = $this->attempts($operation, $since, $userId);
            $remaining = max(0, $limit - $used);
            if ($has && $features[$feature] !== null) {
                $periodUsed = $this->attempts($operation, $report['subscription']['starts_at'], $userId);
                $remaining = min($remaining, max(0, $features[$feature] - $periodUsed));
            }
            $result[$operation] = [
                'used' => $used,
                'daily_limit' => $limit,
                'remaining' => $report['conflict'] ? 0 : $remaining,
                'subscription_feature' => $has,
            ];
        }
        $result['subscription_conflict'] = $report['conflict'];
        $result['platform_available'] = $this->platform()['remaining'] > 0;
        return $result;
    }

    public function permits(int $userId, string $operation): bool
    {
        $report = $this->allowance($userId);
        return $report['platform_available'] && ($report[$operation]['remaining'] ?? 0) > 0;
    }
}
