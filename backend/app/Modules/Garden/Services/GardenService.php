<?php

namespace App\Modules\Garden\Services;

use App\Modules\Garden\Models\Garden;
use App\Modules\Garden\Models\GardenPlant;
use App\Modules\Garden\Models\PlantCareTask;
use App\Modules\Garden\Models\PlantHealthLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class GardenService
{
    public function gardens(int $userId)
    {
        return Garden::query()
            ->where('user_id', $userId)
            ->withCount('plants')
            ->latest('id')
            ->paginate(20);
    }

    public function garden(int $userId, string $id): Garden
    {
        return Garden::query()
            ->where('user_id', $userId)
            ->where('public_id', $id)
            ->firstOrFail();
    }

    public function plant(int $userId, string $id): GardenPlant
    {
        return GardenPlant::query()
            ->where('public_id', $id)
            ->whereHas('garden', fn ($query) =>
                $query->where('user_id', $userId)
            )
            ->firstOrFail();
    }

    private function gardenRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'environment' => [
                'required',
                'in:outdoor,indoor,greenhouse,hydroponic,container',
            ],
            'country_code' => [
                'nullable', 'regex:/^[A-Z]{2}$/',
            ],
            'region' => ['nullable', 'string', 'max:150'],
            'area_m2' => [
                'nullable', 'numeric', 'min:0.01', 'max:9999999999',
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function createGarden(int $userId, array $input)
    {
        $data = Validator::make(
            $input,
            $this->gardenRules()
        )->validate();

        return Garden::create([
            ...$data,
            'user_id' => $userId,
            'status' => 'active',
        ]);
    }

    public function updateGarden(
        int $userId,
        string $id,
        array $input
    ) {
        $data = Validator::make(
            $input,
            $this->gardenRules()
        )->validate();

        return DB::transaction(function () use ($userId, $id, $data) {
            $garden = Garden::query()
                ->where('user_id', $userId)
                ->where('public_id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($garden->status === 'active', 409);

            $garden->update($data);

            return $garden->refresh();
        });
    }

    public function archiveGarden(int $userId, string $id)
    {
        return DB::transaction(function () use ($userId, $id) {
            $garden = Garden::query()
                ->where('user_id', $userId)
                ->where('public_id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            $garden->update(['status' => 'archived']);

            return $garden;
        });
    }

    public function plants(int $userId, string $gardenId)
    {
        return $this->garden($userId, $gardenId)
            ->plants()
            ->latest('id')
            ->paginate(20);
    }

    private function plantRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'plant_species_id' => [
                'nullable', 'integer',
                Rule::exists('plant_species', 'id')
                    ->where('is_active', true)
                    ->where('publication_status', 'published'),
            ],
            'quantity' => [
                'required', 'integer', 'between:1,1000000',
            ],
            'planted_on' => [
                'nullable', 'date_format:Y-m-d',
                'before_or_equal:today',
            ],
            'growth_stage' => [
                'nullable',
                'in:seed,seedling,vegetative,flowering,fruiting,mature,dormant',
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function createPlant(
        int $userId,
        string $gardenId,
        array $input
    ) {
        $data = Validator::make(
            $input,
            $this->plantRules()
        )->validate();

        return DB::transaction(function () use (
            $userId, $gardenId, $data
        ) {
            $garden = Garden::query()
                ->where('user_id', $userId)
                ->where('public_id', $gardenId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($garden->status === 'active', 409);

            return $garden->plants()->create([
                ...$data,
                'status' => 'active',
            ]);
        });
    }

    public function withActivePlant(
        int $userId,
        string $id,
        callable $callback
    ) {
        return DB::transaction(function () use (
            $userId, $id, $callback
        ) {
            $candidate = $this->plant($userId, $id);

            $garden = Garden::query()
                ->where('user_id', $userId)
                ->whereKey($candidate->garden_id)
                ->lockForUpdate()
                ->firstOrFail();

            $plant = GardenPlant::query()
                ->where('garden_id', $garden->id)
                ->whereKey($candidate->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $garden->status === 'active' &&
                $plant->status === 'active',
                409,
                'Garden or plant is archived.'
            );

            return $callback($plant);
        }, 3);
    }

    public function updatePlant(
        int $userId,
        string $id,
        array $input
    ) {
        $data = Validator::make(
            $input,
            $this->plantRules()
        )->validate();

        return $this->withActivePlant(
            $userId,
            $id,
            function ($plant) use ($data) {
                if (array_key_exists('plant_species_id', $data)
                    && (int) ($data['plant_species_id'] ?? 0) !== (int) ($plant->plant_species_id ?? 0)) {
                    abort_if(
                        DB::table('garden_care_plans')->where('garden_plant_id', $plant->id)->exists()
                        || DB::table('garden_ai_health_links as h')->join('plant_health_logs as r', 'r.id', '=', 'h.plant_health_log_id')
                            ->where('r.garden_plant_id', $plant->id)->exists(),
                        409, 'Species cannot change while linked plan or AI health history exists. Archive and record a new plant instead.'
                    );
                }

                $plant->update($data);

                return $plant->refresh();
            }
        );
    }

    public function archivePlant(int $userId, string $id)
    {
        return $this->withActivePlant(
            $userId,
            $id,
            function ($plant) {
                $plant->update(['status' => 'archived']);

                return $plant;
            }
        );
    }

    public function dashboard(int $userId): array
    {
        $plants = GardenPlant::query()
            ->where('status', 'active')
            ->whereHas('garden', fn ($query) =>
                $query->where('user_id', $userId)
                    ->where('status', 'active')
            );

        $tasks = PlantCareTask::query()
            ->where('status', 'pending')
            ->whereIn('garden_plant_id', (clone $plants)->select('id'));

        $today = now()->toDateString();

        return [
            'gardens' => Garden::query()
                ->where('user_id', $userId)
                ->where('status', 'active')
                ->count(),

            'plants' => (clone $plants)->count(),

            'due_today' => (clone $tasks)
                ->whereDate('due_on', $today)
                ->count(),

            'overdue' => (clone $tasks)
                ->whereDate('due_on', '<', $today)
                ->count(),

            'open_health_cases' => PlantHealthLog::query()
                ->where('status', 'open')
                ->whereIn(
                    'garden_plant_id',
                    (clone $plants)->select('id')
                )->count(),

            'upcoming_tasks' => (clone $tasks)
                ->with('plant:id,public_id,name')
                ->orderBy('due_on')
                ->limit(30)
                ->get(),
        ];
    }
}