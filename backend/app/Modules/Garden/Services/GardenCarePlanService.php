<?php

namespace App\Modules\Garden\Services;

use App\Modules\Agriculture\Services\PublicEncyclopediaService;
use App\Modules\Garden\Models\Garden;
use App\Modules\Garden\Models\GardenPlant;
use App\Modules\Recommendations\Services\GrowingAdvisorService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

final class GardenCarePlanService
{
    public function __construct(
        private GardenService $gardens,
        private PublicEncyclopediaService $encyclopedia,
        private GrowingAdvisorService $advisor,
    ) {}

    private function publishedSpecies(string $publicId): object
    {
        $species = $this->encyclopedia->speciesQuery()->where('p.public_id', $publicId)->first();
        abort_unless($species, 404, 'Published species is unavailable.');
        return $species;
    }

    private function evidence(object $species, ?array $recommendation): array
    {
        return [
            'kind' => 'observation_plan',
            'species_public_id' => $species->public_id,
            'species_slug' => $species->slug,
            'name_ar' => $species->name_ar,
            'name_en' => $species->name_en,
            'scientific_name' => $species->scientific_name,
            'advisor' => $recommendation ? [
                'profile_public_id' => $recommendation['profile_public_id'],
                'ranking_score' => $recommendation['ranking_score'],
                'season' => $recommendation['season'],
                'evaluation' => $recommendation['evaluation'],
                'references' => array_map(fn ($item) => [
                    'title' => data_get($item, 'title'),
                    'publisher' => data_get($item, 'publisher'),
                ], $recommendation['references'] ?? []),
            ] : null,
        ];
    }

    public function adopt(int $userId, string $gardenId, array $input): array
    {
        $data = Validator::make($input, [
            'species_public_id' => ['required', 'ulid'],
            'advisor_session_public_id' => ['nullable', 'ulid'],
            'request_key' => ['required', 'uuid'],
            'quantity' => ['required', 'integer', 'between:1,1000000'],
            'start_on' => ['required', 'date_format:Y-m-d'],
            'language' => ['required', 'in:ar,en'],
        ])->validate();

        $request = [
            'species_public_id' => $data['species_public_id'],
            'advisor_session_public_id' => $data['advisor_session_public_id'] ?? null,
            'quantity' => (int) $data['quantity'],
            'start_on' => $data['start_on'],
            'language' => $data['language'],
        ];
        $hash = hash('sha256', json_encode($request, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($userId, $gardenId, $data, $request, $hash) {
            $garden = Garden::where('public_id', $gardenId)->where('user_id', $userId)->lockForUpdate()->firstOrFail();
            $previous = DB::table('garden_care_plans')->where('garden_id', $garden->id)
                ->where('request_key', $data['request_key'])->lockForUpdate()->first();
            if ($previous) {
                abort_unless(hash_equals($previous->request_hash, $hash), 409, 'Request key is already used with different details.');
                return $this->present($previous);
            }
            abort_unless($garden->status === 'active', 409, 'Garden is archived.');
            $this->validateStart($request['start_on']);
            $species = $this->publishedSpecies($request['species_public_id']);

            $session = null;
            $recommendation = null;
            if ($request['advisor_session_public_id']) {
                $session = $this->advisor->show($userId, $request['advisor_session_public_id']);
                abort_unless(($session->input['growing_environment'] ?? null) === $garden->environment, 409, 'Garden environment differs from the saved assessment.');
                foreach (['country_code', 'region'] as $field) {
                    if (!empty($session->input[$field]) && !empty($garden->$field)) {
                        abort_unless(mb_strtolower($session->input[$field]) === mb_strtolower($garden->$field), 409, 'Garden location differs from the saved assessment.');
                    }
                }
                $saved = collect($session->recommendations)->firstWhere('public_id', $species->public_id);
                abort_unless($saved, 422, 'Species is not in this saved assessment.');
                $current = $this->advisor->recommend($session->input);
                $recommendation = collect($current['recommendations'])->firstWhere('public_id', $species->public_id);
                abort_unless($recommendation
                    && ($current['engine_version'] ?? null) === $session->engine_version
                    && ($saved['profile_public_id'] ?? null) === $recommendation['profile_public_id']
                    && ($saved['evaluation'] ?? null) == $recommendation['evaluation']
                    && ($saved['season'] ?? null) === $recommendation['season'],
                    409, 'Scientific assessment has changed. Run and save a new assessment.');
            }

            $plant = $garden->plants()->create([
                'plant_species_id' => $species->id,
                'name' => $request['language'] === 'ar' ? $species->name_ar : $species->name_en,
                'quantity' => $request['quantity'],
                'status' => 'active',
            ]);
            return $this->createPlan($plant, $species, $request['start_on'], $request['language'], $data['request_key'], $hash, $session?->id, $recommendation, $session ? 'advisor' : 'encyclopedia');
        }, 3);
    }

    private function validateStart(string $start): void
    {
        Validator::make(['start_on' => $start], [
            'start_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.now()->addYear()->toDateString()],
        ])->validate();
    }

    public function createForPlant(int $userId, string $plantId, array $input): array
    {
        $data = Validator::make($input, [
            'start_on' => ['required', 'date_format:Y-m-d'],
            'language' => ['required', 'in:ar,en'],
        ])->validate();

        return $this->gardens->withActivePlant($userId, $plantId, function (GardenPlant $plant) use ($data) {
            $existing = DB::table('garden_care_plans')->where('garden_plant_id', $plant->id)->lockForUpdate()->first();
            if ($existing) {
                return $this->present($existing);
            }
            $this->validateStart($data['start_on']);
            abort_unless($plant->plant_species_id, 422, 'Plant must be linked to a published species.');
            $species = $this->encyclopedia->speciesQuery()->where('p.id', $plant->plant_species_id)->first();
            abort_unless($species, 422, 'Plant species no longer has verified published knowledge.');
            return $this->createPlan(
                $plant, $species, $data['start_on'], $data['language'],
                'existing:'.$plant->public_id,
                hash('sha256', json_encode($data, JSON_THROW_ON_ERROR)),
                null, null, 'existing_plant'
            );
        });
    }

    private function createPlan(GardenPlant $plant, object $species, string $start, string $language, string $key, string $hash, ?int $sessionId, ?array $recommendation, string $source): array
    {
        $date = Carbon::createFromFormat('!Y-m-d', $start);
        $planId = DB::table('garden_care_plans')->insertGetId([
            'public_id' => (string) Str::ulid(), 'garden_id' => $plant->garden_id,
            'garden_plant_id' => $plant->id, 'plant_species_id' => $species->id,
            'growing_advisor_session_id' => $sessionId,
            'source' => $source, 'start_on' => $start, 'language' => $language,
            'request_key' => $key, 'request_hash' => $hash,
            'evidence' => json_encode($this->evidence($species, $recommendation), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        // Generic observation milestones, not an automatic crop-specific treatment or watering schedule.
        $steps = [
            ['baseline', 0, 'Record baseline plant condition', 'تسجيل الحالة الأولية للنبات', 'Record visible condition and growing environment before making changes.', 'سجّل الحالة الظاهرة وبيئة النمو قبل إجراء أي تغيير.'],
            ['week_one', 7, 'Review growing conditions', 'مراجعة ظروف النمو', 'Check actual light, moisture and visible changes. Do not apply treatment automatically.', 'تحقق من الإضاءة والرطوبة الفعلية والتغيرات الظاهرة دون تنفيذ علاج تلقائي.'],
            ['week_two', 14, 'Review growth and plant health', 'مراجعة النمو وصحة النبات', 'Record observations and seek qualified advice if concerns persist.', 'سجّل الملاحظات واستشر مختصاً عند استمرار المشكلة.'],
        ];
        foreach ($steps as [$step, $offset, $titleEn, $titleAr, $notesEn, $notesAr]) {
            $task = $plant->tasks()->create([
                'task_type' => 'inspection',
                'title' => $language === 'ar' ? $titleAr : $titleEn,
                'notes' => $language === 'ar' ? $notesAr : $notesEn,
                'due_on' => $date->copy()->addDays($offset)->toDateString(),
                'status' => 'pending',
            ]);
            DB::table('garden_care_plan_tasks')->insert([
                'garden_care_plan_id' => $planId, 'plant_care_task_id' => $task->id, 'step_key' => $step,
            ]);
        }
        return $this->present(DB::table('garden_care_plans')->where('id', $planId)->first());
    }

    public function show(int $userId, string $plantId): ?array
    {
        $plant = $this->gardens->plant($userId, $plantId);
        $plan = DB::table('garden_care_plans')->where('garden_plant_id', $plant->id)->first();
        return $plan ? $this->present($plan) : null;
    }

    private function present(object $plan): array
    {
        $plant = GardenPlant::whereKey($plan->garden_plant_id)->where('garden_id', $plan->garden_id)->firstOrFail();
        $tasks = DB::table('garden_care_plan_tasks as pt')
            ->join('plant_care_tasks as t', 't.id', '=', 'pt.plant_care_task_id')
            ->where('pt.garden_care_plan_id', $plan->id)->where('t.garden_plant_id', $plant->id)
            ->orderBy('t.due_on')->orderBy('t.id')
            ->get(['pt.step_key', 't.public_id', 't.title', 't.notes', 't.due_on', 't.status', 't.completed_at']);
        $evidence = json_decode($plan->evidence, true, 512, JSON_THROW_ON_ERROR);
        $current = $this->encyclopedia->speciesQuery()->where('p.id', $plan->plant_species_id)->exists();
        $profileCurrent = null;
        if (!empty($evidence['advisor']['profile_public_id'])) {
            $profileCurrent = false;
            if ($current) {
                try {
                    $knowledge = $this->encyclopedia->show($evidence['species_slug']);
                    $profileCurrent = $knowledge['growing_profiles']->contains(
                        fn ($profile) => $profile->public_id === $evidence['advisor']['profile_public_id']
                    );
                } catch (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                    // Historical snapshot remains visible even if the source was withdrawn.
                }
            }
        }

        return [
            'public_id' => $plan->public_id,
            'plant_public_id' => $plant->public_id,
            'plant_name' => $plant->name,
            'source' => $plan->source,
            'start_on' => $plan->start_on,
            'evidence' => $evidence,
            'advisor_profile_current' => $profileCurrent,
            'species_currently_published' => $current,
            'species_unchanged' => (int) $plant->plant_species_id === (int) $plan->plant_species_id,
            'tasks' => $tasks,
        ];
    }
}
