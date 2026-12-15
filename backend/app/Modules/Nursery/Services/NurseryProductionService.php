<?php

namespace App\Modules\Nursery\Services;

use App\Modules\Nursery\Models\NurseryProductionBatch;
use App\Modules\Nursery\Models\NurseryBatchEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class NurseryProductionService
{
    public function index()
    {
        return NurseryProductionBatch::query()
            ->latest('id')
            ->paginate(20);
    }

    public function create(int $actor, array $input)
    {
        $data = Validator::make($input, [
            'organization_id' => [
                'required', 'integer', 'exists:organizations,id',
            ],
            'plant_species_id' => [
                'required', 'integer',
                Rule::exists('plant_species', 'id')
                    ->where('is_active', true)
                    ->where('publication_status', 'published'),
            ],
            'reference' => [
                'required', 'string', 'max:80',
                Rule::unique('nursery_production_batches', 'reference')
                    ->where(
                        'organization_id',
                        $input['organization_id'] ?? 0
                    ),
            ],
            'propagation_method' => [
                'required',
                'in:seed,cutting,grafting,division,tissue_culture,other',
            ],
            'initial_quantity' => [
                'required', 'integer', 'between:1,10000000',
            ],
            'started_on' => [
                'required', 'date_format:Y-m-d',
                'before_or_equal:today',
            ],
            'expected_ready_on' => [
                'nullable', 'date_format:Y-m-d',
                'after_or_equal:started_on',
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        return NurseryProductionBatch::create([
            ...$data,
            'created_by' => $actor,
            'lost_quantity' => 0,
            'stage' => 'propagation',
            'status' => 'active',
        ]);
    }

    public function details(string $id): array
    {
        $batch = NurseryProductionBatch::query()
            ->where('public_id', $id)
            ->firstOrFail();

        return [
            'batch' => $batch,
            'remaining_quantity' =>
                $batch->initial_quantity - $batch->lost_quantity,
            'events' => NurseryBatchEvent::query()
                ->where('nursery_production_batch_id', $batch->id)
                ->latest('id')
                ->paginate(30),
        ];
    }

    public function event(
        int $actor,
        string $id,
        array $input
    ) {
        $data = Validator::make($input, [
            'request_key' => [
                'required', 'string', 'max:80',
                'regex:/^[a-zA-Z0-9:_-]+$/',
            ],
            'event_type' => [
                'required', 'in:loss,stage_change,observation,close',
            ],
            'quantity' => [
                'required_if:event_type,loss',
                'nullable', 'integer', 'between:1,10000000',
            ],
            'stage' => [
                'required_if:event_type,stage_change',
                'nullable',
                'in:propagation,establishment,growing,hardening,ready',
            ],
            'notes' => ['required', 'string', 'max:5000'],
        ])->validate();

        return DB::transaction(function () use ($actor, $id, $data) {
            $batch = NurseryProductionBatch::query()
                ->where('public_id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = NurseryBatchEvent::query()
                ->where('nursery_production_batch_id', $batch->id)
                ->where('request_key', $data['request_key'])
                ->first();

            $quantity = $data['event_type'] === 'loss'
                ? (int) $data['quantity']
                : null;

            $stage = $data['event_type'] === 'stage_change'
                ? $data['stage']
                : null;

            if ($existing) {
                abort_unless(
                    $existing->event_type === $data['event_type'] &&
                    ($existing->quantity === null
                        ? null : (int) $existing->quantity) === $quantity &&
                    $existing->stage === $stage &&
                    $existing->notes === $data['notes'] &&
                    (int) $existing->actor_user_id === $actor,
                    409
                );

                return $existing;
            }

            abort_unless($batch->status === 'active', 409);

            if ($data['event_type'] === 'loss') {
                $remaining = $batch->initial_quantity -
                    $batch->lost_quantity;

                if ($quantity > $remaining) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Loss exceeds remaining quantity.',
                    ]);
                }

                $batch->lost_quantity += $quantity;
            }

            if ($data['event_type'] === 'stage_change') {
                $stages = [
                    'propagation',
                    'establishment',
                    'growing',
                    'hardening',
                    'ready',
                ];

                $current = array_search(
                    $batch->stage,
                    $stages,
                    true
                );

                abort_unless(
                    $current !== false &&
                    ($stages[$current + 1] ?? null) === $stage,
                    422,
                    'Invalid production stage transition.'
                );

                abort_unless(
                    $batch->initial_quantity > $batch->lost_quantity,
                    422,
                    'No remaining plants.'
                );

                $batch->stage = $stage;
            }

            if ($data['event_type'] === 'close') {
                abort_unless(
                    $batch->stage === 'ready' ||
                    $batch->initial_quantity === $batch->lost_quantity,
                    422
                );

                $batch->status = 'closed';
            }

            $batch->save();

            return NurseryBatchEvent::create([
                'nursery_production_batch_id' => $batch->id,
                'actor_user_id' => $actor,
                'request_key' => $data['request_key'],
                'event_type' => $data['event_type'],
                'quantity' => $quantity,
                'stage' => $stage,
                'notes' => $data['notes'],
            ]);
        }, 3);
    }
}