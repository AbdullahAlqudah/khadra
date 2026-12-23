<?php

namespace App\Modules\ArtificialIntelligence\Services;

use App\Modules\ArtificialIntelligence\Models\AiConversation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class AiConversationService
{
    public function __construct(
        private AiProviderManager $providers,
        private AiUsageService $usage
    ) {}

    public function index(int $userId)
    {
        return AiConversation::query()
            ->where('user_id', $userId)
            ->latest('updated_at')
            ->paginate(20);
    }

    public function create(int $userId, array $input)
    {
        $data = Validator::make($input, [
            'title' => ['required', 'string', 'max:150'],
            'language' => ['required', 'in:ar,en'],
        ])->validate();

        return AiConversation::create([
            ...$data,
            'user_id' => $userId,
            'status' => 'active',
        ]);
    }

    public function find(int $userId, string $id): AiConversation
    {
        return AiConversation::query()
            ->where('user_id', $userId)
            ->where('public_id', $id)
            ->firstOrFail();
    }

    public function messages(int $userId, string $id)
    {
        return $this->find($userId, $id)
            ->messages()
            ->latest('id')
            ->paginate(30);
    }

    public function archive(int $userId, string $id)
    {
        return DB::transaction(function () use ($userId, $id) {
            $conversation = AiConversation::query()
                ->where('user_id', $userId)
                ->where('public_id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            $conversation->update(['status' => 'archived']);

            return $conversation;
        });
    }

    public function send(int $userId, string $id, array $input): array
    {
        $conversation = $this->find($userId, $id);

        $data = Validator::make($input, [
            'message' => ['required', 'string', 'max:'.config('khadra-ai.max_message_length', 4000)],
            'request_key' => ['required', 'uuid'],
            'consent' => ['required', 'accepted'],
            'confirmed_provider' => ['required', 'in:openai,gemini'],
            'consent_version' => ['required', 'string', 'max:30'],
        ])->validate();

        $message = trim($data['message']);
        if ($message === '') {
            throw \Illuminate\Validation\ValidationException::withMessages(['message' => 'A message is required.']);
        }

        $provider = $this->providers->resolve();
        $providerName = (string) config('khadra-ai.provider');
        abort_unless($provider->available(), 503, 'AI provider has not been configured.');
        abort_unless($data['confirmed_provider'] === $providerName
            && $data['consent_version'] === AiBudgetService::CHAT_CONSENT_VERSION, 409,
            'Provider or consent requirements changed. Refresh and confirm again.');
        $model = (string) config($providerName === 'gemini' ? 'khadra-ai.gemini_model' : 'khadra-ai.model');
        abort_unless($model !== '' && mb_strlen($model) <= 100, 503, 'AI model is not configured.');
        $fingerprint = hash_hmac('sha256', $conversation->public_id."\n".$message, (string) config('app.key'));

        $reserved = DB::transaction(function () use ($userId, $conversation, $data, $fingerprint, $providerName, $model) {
            $budget = app(AiBudgetService::class);
            $budget->lockAdmission();
            abort_unless(DB::table('users')->where('id', $userId)->lockForUpdate()->first(), 404);
            $current = AiConversation::where('id', $conversation->id)->where('user_id', $userId)->lockForUpdate()->firstOrFail();
            $prior = DB::table('ai_chat_attempts')->where('user_id', $userId)
                ->where('request_key', strtolower($data['request_key']))->lockForUpdate()->first();

            if ($prior) {
                abort_unless($prior->ai_conversation_id == $current->id
                    && hash_equals($prior->fingerprint, $fingerprint), 409, 'Request key does not match this message.');
                if ($prior->status === 'completed') {
                    return ['replay' => [
                        'user_message' => $current->messages()->findOrFail($prior->user_message_id),
                        'assistant_message' => $current->messages()->findOrFail($prior->assistant_message_id),
                    ]];
                }
                if ($prior->status === 'running' && \Illuminate\Support\Carbon::parse($prior->started_at)->lte(now()->subMinutes(3))) {
                    $this->expireAttempt($userId, $prior->id);
                }
                return ['closed' => true];
            }

            abort_unless($current->status === 'active', 409, 'Conversation is archived.');
            $running = DB::table('ai_chat_attempts')->where('ai_conversation_id', $current->id)
                ->where('status', 'running')->lockForUpdate()->first();
            if ($running) {
                abort_if(\Illuminate\Support\Carbon::parse($running->started_at)->gt(now()->subMinutes(3)), 409, 'Conversation is busy.');
                $this->expireAttempt($userId, $running->id);
            }
            if (!$budget->permits($userId, 'chat')) {
                return ['denied' => true];
            }
            $attemptId = DB::table('ai_chat_attempts')->insertGetId([
                'user_id' => $userId,
                'ai_conversation_id' => $current->id,
                'request_key' => strtolower($data['request_key']),
                'fingerprint' => $fingerprint,
                'provider' => $providerName,
                'model' => $model,
                'consent_version' => AiBudgetService::CHAT_CONSENT_VERSION,
                'status' => 'running',
                'started_at' => now(),
            ]);
            $this->usage->record($userId, 'chat', 'started');
            return ['attempt' => $attemptId];
        }, 3);

        if (isset($reserved['replay'])) {
            return $reserved['replay'];
        }
        abort_if(isset($reserved['closed']), 409, 'Request already started or closed. Check history before starting a new attempt.');
        abort_if(isset($reserved['denied']), 429, 'AI request allowance reached. Please try later.');
        $attemptId = $reserved['attempt'];

        try {
            $history = $conversation->messages()->latest('id')->limit(19)->get(['role', 'content'])
                ->reverse()->values()->map(fn ($row) => ['role' => $row->role, 'content' => mb_substr($row->content, 0, 4000)])->all();
            $history[] = ['role' => 'user', 'content' => $message];
            $knowledge = array_slice(app(AiKnowledgeService::class)->retrieve($message), 0, 3);
            $result = $provider->chat($history, $knowledge, $conversation->language);
            abort_unless(($result['provider'] ?? null) === $providerName
                && ($result['model'] ?? null) === $model
                && is_string($result['content'] ?? null) && trim($result['content']) !== ''
                && mb_strlen($result['content']) <= 20000, 503, 'Invalid AI response.');

            return DB::transaction(function () use ($userId, $conversation, $message, $result, $knowledge, $attemptId) {
                $current = AiConversation::where('id', $conversation->id)
                    ->where('user_id', $userId)->lockForUpdate()->firstOrFail();
                $attempt = DB::table('ai_chat_attempts')->where('id', $attemptId)
                    ->where('ai_conversation_id', $current->id)->lockForUpdate()->first();
                abort_unless($attempt && $attempt->status === 'running' && $current->status === 'active', 409);
                $userMessage = $current->messages()->create(['role' => 'user', 'content' => $message]);
                $assistantMessage = $current->messages()->create([
                    'role' => 'assistant', 'content' => $result['content'],
                    'provider' => $result['provider'], 'model' => $result['model'], 'references' => $knowledge,
                ]);
                $current->touch();
                DB::table('ai_chat_attempts')->where('id', $attemptId)->update([
                    'status' => 'completed', 'finished_at' => now(),
                    'user_message_id' => $userMessage->id, 'assistant_message_id' => $assistantMessage->id,
                ]);
                $this->usage->record($userId, 'chat', 'completed', null, $result);
                return ['user_message' => $userMessage, 'assistant_message' => $assistantMessage];
            }, 3);
        } catch (\Throwable $exception) {
            DB::transaction(function () use ($userId, $attemptId) {
                $updated = DB::table('ai_chat_attempts')->where('id', $attemptId)->where('status', 'running')
                    ->update(['status' => 'failed', 'finished_at' => now(), 'error_code' => 'chat_unavailable']);
                if ($updated) {
                    $this->usage->record($userId, 'chat', 'failed', 'chat_unavailable');
                }
            }, 3);
            throw new ServiceUnavailableHttpException(null, 'Chat could not be completed. Check history before starting another attempt.');
        }
    }

    private function expireAttempt(int $userId, int $attemptId): void
    {
        $updated = DB::table('ai_chat_attempts')->where('id', $attemptId)->where('status', 'running')
            ->update(['status' => 'failed', 'finished_at' => now(), 'error_code' => 'attempt_expired']);
        if ($updated) {
            $this->usage->record($userId, 'chat', 'failed', 'attempt_expired');
        }
    }
}