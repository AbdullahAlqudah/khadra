<?php

namespace App\Modules\Garden\Services;

use App\Modules\Garden\Models\GardenPlant;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PlantCareService
{
    public function __construct(
        private GardenService $gardens
    ) {}

    public function index(
        int $userId,
        string $plantId,
        string $resource
    ) {
        $plant = $this->gardens->plant($userId, $plantId);

        return match ($resource) {
            'tasks' => $plant->tasks()
                ->orderBy('due_on')->paginate(30),

            'growth' => $plant->growthLogs()
                ->latest('observed_on')->paginate(30),

            'health' => $plant->healthLogs()
                ->latest('observed_on')->paginate(30),

            default => abort(404),
        };
    }

    public function create(
        int $userId,
        string $plantId,
        string $resource,
        array $input
    ) {
        return $this->gardens->withActivePlant(
            $userId,
            $plantId,
            function (GardenPlant $plant) use ($resource, $input) {
                return match ($resource) {
                    'tasks' => $this->createTask($plant, $input),
                    'growth' => $this->createGrowth($plant, $input),
                    'health' => $this->createHealth($plant, $input),
                    default => abort(404),
                };
            }
        );
    }

    private function createTask(GardenPlant $plant, array $input)
    {
        $data = Validator::make($input, [
            'title' => ['required', 'string', 'max:150'],
            'task_type' => [
                'required',
                'in:watering,fertilizing,pruning,inspection,repotting,harvest,other',
            ],
            'due_on' => ['required', 'date_format:Y-m-d'],
            'repeat_every_days' => [
                'nullable', 'integer', 'between:1,365',
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        return $plant->tasks()->create([
            ...$data,
            'status' => 'pending',
        ]);
    }

    private function createGrowth(GardenPlant $plant, array $input)
    {
        $data = Validator::make($input, [
            'observed_on' => [
                'required', 'date_format:Y-m-d',
                'before_or_equal:today',
            ],
            'height_cm' => [
                'nullable', 'numeric', 'between:0,1000000',
            ],
            'leaf_count' => [
                'nullable', 'integer', 'between:0,10000000',
            ],
            'growth_stage' => [
                'nullable',
                'in:seed,seedling,vegetative,flowering,fruiting,mature,dormant',
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        if (
            ($data['height_cm'] ?? null) === null &&
            ($data['leaf_count'] ?? null) === null &&
            empty($data['growth_stage']) &&
            empty($data['notes'])
        ) {
            throw ValidationException::withMessages([
                'observation' => 'Provide at least one observation.',
            ]);
        }

        return $plant->growthLogs()->create($data);
    }

    private function createHealth(GardenPlant $plant, array $input)
    {
        $data = Validator::make($input, [
            'observed_on' => [
                'required', 'date_format:Y-m-d',
                'before_or_equal:today',
            ],
            'symptoms' => ['required', 'string', 'max:5000'],
            'severity' => ['required', 'in:low,moderate,high,critical'],
            'actions_taken' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        return $plant->healthLogs()->create([
            ...$data,
            'status' => 'open',
        ]);
    }

    public function completeTask(
        int $userId,
        string $plantId,
        string $taskId
    ) {
        return $this->gardens->withActivePlant(
            $userId,
            $plantId,
            function ($plant) use ($taskId) {
                $task = $plant->tasks()
                    ->where('public_id', $taskId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($task->status === 'completed') {
                    return $task;
                }

                abort_unless($task->status === 'pending', 409);

                $task->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);

                if ($task->repeat_every_days) {
                    $nextDate = now()
                        ->startOfDay()
                        ->addDays($task->repeat_every_days)
                        ->toDateString();

                    $plant->tasks()->create([
                        'title' => $task->title,
                        'task_type' => $task->task_type,
                        'due_on' => $nextDate,
                        'repeat_every_days' => $task->repeat_every_days,
                        'notes' => $task->notes,
                        'status' => 'pending',
                    ]);
                }

                return $task->refresh();
            }
        );
    }

    public function cancelTask(
        int $userId,
        string $plantId,
        string $taskId
    ) {
        return $this->gardens->withActivePlant(
            $userId,
            $plantId,
            function ($plant) use ($taskId) {
                $task = $plant->tasks()
                    ->where('public_id', $taskId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($task->status === 'cancelled') {
                    return $task;
                }

                abort_unless($task->status === 'pending', 409);

                $task->update(['status' => 'cancelled']);

                return $task;
            }
        );
    }

    public function resolveHealth(
        int $userId,
        string $plantId,
        string $recordId,
        array $input
    ) {
        $data = Validator::make($input, [
            'actions_taken' => ['required', 'string', 'max:5000'],
        ])->validate();

        return $this->gardens->withActivePlant(
            $userId,
            $plantId,
            function ($plant) use ($recordId, $data) {
                $record = $plant->healthLogs()
                    ->where('public_id', $recordId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($record->status === 'resolved') {
                    return $record;
                }

                $record->update([
                    'status' => 'resolved',
                    'actions_taken' => $data['actions_taken'],
                    'resolved_at' => now(),
                ]);

                return $record;
            }
        );
    }
}