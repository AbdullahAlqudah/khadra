<?php

namespace App\Modules\Quality\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class QualityService
{
    public function createInspection(array $input): object
    {
        $data = Validator::make($input, [
            'organization_id' => 'required|integer|exists:organizations,id',
            'inspector_user_id' => 'required|integer|exists:users,id',
            'inspection_type' => 'required|in:product,warehouse,service,equipment,project',
            'subject' => 'required|string|max:200',
            'scheduled_at' => 'required|date',
        ])->validate();

        return $this->insert('quality_inspections', $data);
    }

    public function createAction(array $input): object
    {
        $data = Validator::make($input, [
            'quality_inspection_id' => 'required|integer',
            'assigned_to' => 'required|integer|exists:users,id',
            'description' => 'required|string|max:5000',
            'due_on' => 'required|date_format:Y-m-d|after_or_equal:today',
        ])->validate();

        return DB::transaction(function () use ($data) {
            $inspection = DB::table('quality_inspections')
                ->where('id', $data['quality_inspection_id'])
                ->lockForUpdate()->first();

            abort_unless(
                $inspection && $inspection->status === 'failed',
                422,
                'A failed inspection is required.'
            );

            return $this->insert('quality_corrective_actions', $data);
        }, 3);
    }

    public function transition(
        string $resource,
        string $publicId,
        int $actor,
        array $input
    ): object {
        $data = Validator::make($input, [
            'status' => 'required|string|max:30',
            'notes' => 'nullable|string|max:5000',
            'score' => 'nullable|integer|min:0|max:100',
        ])->validate();

        $table = match ($resource) {
            'inspections' => 'quality_inspections',
            'corrective-actions' => 'quality_corrective_actions',
            default => abort(404),
        };

        return DB::transaction(function () use (
            $resource, $table, $publicId, $actor, $data
        ) {
            $record = DB::table($table)
                ->where('public_id', $publicId)
                ->lockForUpdate()->first();

            abort_unless($record, 404);

            if ($record->status === $data['status']) {
                return $record;
            }

            abort_unless(
                WorkflowRules::allows(
                    $resource, $record->status, $data['status']
                ),
                422,
                'Invalid status transition.'
            );

            $changes = [
                'status' => $data['status'],
                'updated_at' => now(),
            ];

            if (
                $resource === 'inspections' &&
                in_array($data['status'], ['passed', 'failed'], true)
            ) {
                abort_unless(
                    isset($data['score']) &&
                    filled($data['notes'] ?? null),
                    422,
                    'Score and findings are required.'
                );

                $changes['score'] = $data['score'];
                $changes['findings'] = $data['notes'];
                $changes['completed_at'] = now();
            }

            if (
                $resource === 'corrective-actions' &&
                $data['status'] === 'resolved'
            ) {
                abort_unless(filled($data['notes'] ?? null), 422);

                $changes['resolution'] = $data['notes'];
            }

            if (
                $resource === 'corrective-actions' &&
                $data['status'] === 'verified'
            ) {
                abort_if(
                    (int) $record->assigned_to === $actor,
                    422,
                    'Independent verification is required.'
                );

                $changes['verified_by'] = $actor;
                $changes['verified_at'] = now();
            }

            DB::table($table)->where('id', $record->id)->update($changes);

            return DB::table($table)->find($record->id);
        }, 3);
    }

    private function insert(string $table, array $data): object
    {
        $id = DB::table($table)->insertGetId([
            ...$data,
            'public_id' => (string) Str::ulid(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table($table)->find($id);
    }
}