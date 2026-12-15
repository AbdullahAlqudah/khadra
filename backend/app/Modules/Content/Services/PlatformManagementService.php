<?php

namespace App\Modules\Content\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PlatformManagementService
{
    private function table(string $resource): string
    {
        return PlatformResources::TABLES[$resource] ?? abort(404);
    }

    public function index(string $resource)
    {
        return DB::table($this->table($resource))
            ->orderByDesc('id')->paginate(25);
    }

    public function save(
        string $resource,
        int $actor,
        array $input,
        ?string $publicId = null
    ): object {
        $table = $this->table($resource);

        return DB::transaction(function () use (
            $resource, $actor, $input, $publicId, $table
        ) {
            $record = $publicId
                ? DB::table($table)->where('public_id', $publicId)
                    ->lockForUpdate()->first()
                : null;

            if ($publicId) {
                abort_unless($record, 404);

                if (isset($record->status)) {
                    abort_unless(
                        $record->status === 'draft',
                        422,
                        'Only draft records can be edited.'
                    );
                }

                abort_if(
                    $resource === 'metrics',
                    422,
                    'Metric definitions are immutable.'
                );
            }

            $rules = PlatformResources::rules($resource);

            foreach (['slug', 'code'] as $key) {
                if (isset($rules[$key])) {
                    $unique = Rule::unique($table, $key);

                    if ($record) {
                        $unique->ignore($record->id);
                    }

                    $rules[$key] = [
                        ...explode('|', $rules[$key]),
                        $unique,
                    ];
                }
            }

            $data = Validator::make($input, $rules)->validate();

            if (isset($data['sustainability_metric_id'])) {
                abort_unless(
                    DB::table('sustainability_metrics')
                        ->where('id', $data['sustainability_metric_id'])
                        ->where('is_active', true)->exists(),
                    422,
                    'An active metric is required.'
                );
            }

            if ($resource === 'records') {
                DB::table('organizations')
                    ->where('id', $data['organization_id'])
                    ->lockForUpdate()->first();

                abort_if(
                    DB::table($table)
                        ->where('organization_id', $data['organization_id'])
                        ->where('sustainability_metric_id', $data['sustainability_metric_id'])
                        ->where('recorded_on', $data['recorded_on'])
                        ->exists(),
                    422,
                    'Daily record already exists.'
                );

                $data['recorded_by'] = $actor;
            }

            if (isset($data['content_category_id'])) {
                abort_unless(
                    DB::table('content_categories')
                        ->where('id', $data['content_category_id'])
                        ->where('is_active', true)->exists(),
                    422,
                    'Category is inactive.'
                );
            }

            if ($record) {
                DB::table($table)->where('id', $record->id)->update([
                    ...$data,
                    'updated_at' => now(),
                ]);

                return DB::table($table)->find($record->id);
            }

            if (in_array($resource, [
                'initiatives', 'partnerships', 'targets', 'entries',
            ], true)) {
                $data['created_by'] = $actor;
            }

            $id = DB::table($table)->insertGetId([
                ...$data,
                'public_id' => (string) Str::ulid(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return DB::table($table)->find($id);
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
        ])->validate();

        $table = $this->table($resource);

        return DB::transaction(function () use (
            $resource, $publicId, $actor, $data, $table
        ) {
            $record = DB::table($table)
                ->where('public_id', $publicId)
                ->lockForUpdate()->first();

            abort_unless($record, 404);
            abort_unless(isset($record->status), 422);

            if ($record->status === $data['status']) {
                return $record;
            }

            abort_unless(
                PlatformResources::allows(
                    $resource, $record->status, $data['status']
                ),
                422,
                'Invalid status transition.'
            );

            $changes = [
                'status' => $data['status'],
                'updated_at' => now(),
            ];

            if ($resource === 'records' && $data['status'] === 'verified') {
                abort_if(
                    (int) $record->recorded_by === $actor,
                    422,
                    'Independent verification is required.'
                );

                $changes['verified_by'] = $actor;
                $changes['verified_at'] = now();
            }

            if ($resource === 'entries') {
                $changes['published_at'] =
                    $data['status'] === 'published' ? now() : null;

                $changes['published_by'] =
                    $data['status'] === 'published' ? $actor : null;
            }

            DB::table($table)->where('id', $record->id)->update($changes);

            return DB::table($table)->find($record->id);
        }, 3);
    }

    public function options(): array
    {
        return [
            'organizations' => DB::table('organizations')
                ->orderBy('id')->limit(200)
                ->get(['id', 'public_id', 'legal_name', 'commercial_name']),
            'metrics' => DB::table('sustainability_metrics')
                ->where('is_active', true)->orderBy('id')->limit(200)
                ->get(['id', 'name_ar', 'name_en', 'unit']),
            'categories' => DB::table('content_categories')
                ->where('is_active', true)->orderBy('id')->limit(200)
                ->get(['id', 'name_ar', 'name_en']),
        ];
    }
}