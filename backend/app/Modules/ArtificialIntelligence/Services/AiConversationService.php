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

    public function send(
        int $userId,
        string $id,
        array $input
    ): array {
        $conversation = $this->find($userId, $id);

        abort_unless($conversation->status === 'active', 409);

        Validator::make($input, [
            'message' => [
                'required',
                'string',
                'max:'.config('khadra-ai.max_message_length', 4000),
            ],
        ])->validate();

        if (!$this->providers->resolve()->available()) {
            $this->usage->record(
                $userId,
                'chat',
                'unavailable',
                'provider_disabled'
            );

            throw new ServiceUnavailableHttpException(
                null,
                'AI provider has not been configured.'
            );
        }

        $message = trim($input['message']);

        if ($message === '') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'message' => 'A message is required.',
            ]);
        }

        $lock = \Illuminate\Support\Facades\Cache::lock(
            'khadra-ai-conversation:'.$conversation->id,
            120
        );

        abort_unless($lock->get(), 409, 'Conversation is busy.');

        try {
            $conversation = $this->find($userId, $id);

            abort_unless($conversation->status === 'active', 409);

            $history = $conversation->messages()
                ->latest('id')
                ->limit(20)
                ->get(['role', 'content'])
                ->reverse()
                ->values()
                ->toArray();

            $history[] = [
                'role' => 'user',
                'content' => $message,
            ];

            $knowledge = app(AiKnowledgeService::class)
                ->retrieve($message);

            $result = $this->providers->resolve()->chat(
                $history,
                $knowledge,
                $conversation->language
            );

            abort_unless(
                is_string($result['content'] ?? null)
                && trim($result['content']) !== ''
                && mb_strlen($result['content']) <= 20000,
                503,
                'Invalid AI response.'
            );

            return DB::transaction(function () use (
                $userId,
                $id,
                $message,
                $result,
                $knowledge
            ) {
                $conversation = AiConversation::query()
                    ->where('user_id', $userId)
                    ->where('public_id', $id)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless($conversation->status === 'active', 409);

                $userMessage = $conversation->messages()->create([
                    'role' => 'user',
                    'content' => $message,
                ]);

                $assistantMessage = $conversation->messages()->create([
                    'role' => 'assistant',
                    'content' => $result['content'],
                    'provider' => $result['provider'],
                    'model' => $result['model'],
                    'references' => $knowledge,
                ]);

                $conversation->touch();

                $this->usage->record(
                    $userId,
                    'chat',
                    'completed'
                );

                return [
                    'user_message' => $userMessage,
                    'assistant_message' => $assistantMessage,
                ];
            });
        } finally {
            $lock->release();
        }
    }
}