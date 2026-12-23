<?php

namespace App\Modules\ArtificialIntelligence\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ArtificialIntelligence\Services\AiProviderManager;
use App\Modules\ArtificialIntelligence\Services\AiConversationService;
use App\Modules\ArtificialIntelligence\Services\PlantDiagnosisService;
use App\Modules\ArtificialIntelligence\Services\AiUsageService;
use Illuminate\Http\Request;

class AiController extends Controller
{
    public function __construct(
        private AiProviderManager $providers,
        private AiConversationService $conversations,
        private PlantDiagnosisService $diagnoses,
        private AiUsageService $usage
    ) {}

    public function status(Request $request)
    {
        return response()->json([
            'data' => [
                ...$this->providers->status(),
                'chat_consent_version' => \App\Modules\ArtificialIntelligence\Services\AiBudgetService::CHAT_CONSENT_VERSION,
                'allowance' => app(\App\Modules\ArtificialIntelligence\Services\AiBudgetService::class)->allowance($request->user()->id),
            ],
        ]);
    }

    public function conversations(Request $request)
    {
        return response()->json([
            'data' => $this->conversations->index($request->user()->id),
        ]);
    }

    public function createConversation(Request $request)
    {
        return response()->json([
            'data' => $this->conversations->create(
                $request->user()->id,
                $request->all()
            ),
        ], 201);
    }

    public function messages(Request $request, string $conversation)
    {
        return response()->json([
            'data' => $this->conversations->messages(
                $request->user()->id,
                $conversation
            ),
        ]);
    }

    public function send(Request $request, string $conversation)
    {
        return response()->json([
            'data' => $this->conversations->send(
                $request->user()->id,
                $conversation,
                $request->all()
            ),
        ]);
    }

    public function archive(Request $request, string $conversation)
    {
        return response()->json([
            'data' => $this->conversations->archive(
                $request->user()->id,
                $conversation
            ),
        ]);
    }

    public function diagnoses(Request $request)
    {
        return response()->json([
            'data' => $this->diagnoses->index($request->user()->id),
        ]);
    }

    public function createDiagnosis(Request $request)
    {
        return response()->json([
            'data' => $this->diagnoses->create(
                $request->user()->id,
                $request->all()
            ),
        ], 201);
    }

    public function diagnosis(Request $request, string $diagnosis)
    {
        return response()->json([
            'data' => $this->diagnoses->find(
                $request->user()->id,
                $diagnosis
            ),
        ]);
    }

    public function image(Request $request, string $diagnosis)
    {
        return $this->diagnoses->image(
            $request->user()->id,
            $diagnosis
        );
    }

    public function analyze(Request $request, string $diagnosis, \App\Modules\ArtificialIntelligence\Services\AiDiagnosisAnalysisService $analysis)
    {
        $data = $request->validate([
            'consent' => ['required', 'accepted'],
            'confirmed_provider' => ['required', 'in:openai,gemini'],
            'consent_version' => ['required', 'string', 'max:30'],
        ]);

        if (!app()->environment('testing') && function_exists('set_time_limit')) {
            @set_time_limit(70);
        }

        return response()->json([
            'data' => $analysis->analyze($request->user()->id, $diagnosis, $data['confirmed_provider'], $data['consent_version']),
        ]);
    }

    public function diagnosisAttempts(Request $request, string $diagnosis, \App\Modules\ArtificialIntelligence\Services\AiDiagnosisAnalysisService $analysis)
    {
        return response()->json(['data' => $analysis->attempts($request->user()->id, $diagnosis)]);
    }

    public function overview()
    {
        return response()->json([
            'data' => [
                'provider' => $this->providers->status(),
                ...$this->usage->overview(),
                'diagnosis_execution' => app(\App\Modules\ArtificialIntelligence\Services\AiDiagnosisAnalysisService::class)->overview(),
            ],
        ]);
    }
}