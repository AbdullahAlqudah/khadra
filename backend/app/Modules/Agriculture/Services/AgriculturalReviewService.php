<?php

namespace App\Modules\Agriculture\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class AgriculturalReviewService
{
    private const TARGETS = [
        'species' => 'plant_species',
        'growing-profiles' => 'plant_growing_profiles',
        'seasons' => 'plant_growing_seasons',
        'irrigation' => 'plant_irrigation_profiles',
        'nutrition' => 'plant_nutrition_profiles',
        'conditions' => 'plant_health_conditions',
        'treatments' => 'plant_treatments',
    ];

    private function target(string $resource): string
    {
        $table = self::TARGETS[$resource] ?? null;

        abort_unless($table, 404);

        return $table;
    }

    private function record(
        string $table,
        string $publicId
    ): object {
        $record = DB::table($table)
            ->where('public_id', $publicId)
            ->lockForUpdate()
            ->first();

        abort_unless($record, 404);

        return $record;
    }

    public function verifySource(
        string $publicId,
        int $actor
    ): object {
        return DB::transaction(function () use ($publicId, $actor) {
            $source = $this->record(
                'scientific_sources',
                $publicId
            );

            if (!$source->url && !$source->doi && !$source->publisher) {
                throw ValidationException::withMessages([
                    'source' => 'A traceable scientific reference is required.',
                ]);
            }

            DB::table('scientific_sources')
                ->where('id', $source->id)
                ->update([
                    'verification_status' => 'verified',
                    'verified_by' => $actor,
                    'verified_at' => now(),
                    'updated_at' => now(),
                ]);

            return DB::table('scientific_sources')
                ->where('id', $source->id)
                ->first();
        }, 3);
    }

    public function cite(
        string $resource,
        string $publicId,
        array $input
    ): object {
        $data = Validator::make($input, [
            'scientific_source_id' => [
                'required', 'integer',
                Rule::exists('scientific_sources', 'id'),
            ],
            'page_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        $table = $this->target($resource);

        return DB::transaction(function () use (
            $table,
            $publicId,
            $data
        ) {
            $record = $this->record($table, $publicId);

            $source = DB::table('scientific_sources')
                ->where('id', $data['scientific_source_id'])
                ->lockForUpdate()
                ->first();

            abort_unless($source, 404);

            $key = [
                'scientific_source_id' => $source->id,
                'citable_type' => $table,
                'citable_id' => $record->id,
            ];

            $existing = DB::table('agricultural_citations')
                ->where($key)
                ->first();

            if ($existing) {
                DB::table('agricultural_citations')
                    ->where('id', $existing->id)
                    ->update([
                        'page_reference' => $data['page_reference'] ?? null,
                        'notes' => $data['notes'] ?? null,
                        'updated_at' => now(),
                    ]);
            } else {
                DB::table('agricultural_citations')->insert(
                    $key + [
                        'page_reference' => $data['page_reference'] ?? null,
                        'notes' => $data['notes'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }

            $this->markDraft($table, $record->id);

            return DB::table('agricultural_citations')
                ->where($key)
                ->first();
        }, 3);
    }

    public function linkCondition(
        string $conditionPublicId,
        array $input
    ): object {
        $data = Validator::make($input, [
            'plant_species_id' => [
                'required', 'integer',
                Rule::exists('plant_species', 'id')
                    ->where('is_active', true),
            ],
            'susceptibility' => [
                'nullable',
                Rule::in(['low', 'moderate', 'high', 'unknown']),
            ],
        ])->validate();

        return DB::transaction(function () use (
            $conditionPublicId,
            $data
        ) {
            $condition = $this->record(
                'plant_health_conditions',
                $conditionPublicId
            );

            $key = [
                'plant_health_condition_id' => $condition->id,
                'plant_species_id' => $data['plant_species_id'],
            ];

            $existing = DB::table('plant_health_condition_species')
                ->where($key)
                ->first();

            if ($existing) {
                DB::table('plant_health_condition_species')
                    ->where('id', $existing->id)
                    ->update([
                        'susceptibility' => $data['susceptibility'] ?? null,
                        'updated_at' => now(),
                    ]);
            } else {
                DB::table('plant_health_condition_species')
                    ->insert($key + [
                        'susceptibility' => $data['susceptibility'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
            }

            $this->markDraft(
                'plant_health_conditions',
                $condition->id
            );

            return DB::table('plant_health_condition_species')
                ->where($key)
                ->first();
        }, 3);
    }

    public function publish(
        string $resource,
        string $publicId,
        int $actor
    ): object {
        $table = $this->target($resource);

        return DB::transaction(function () use (
            $table,
            $publicId,
            $actor
        ) {
            $record = $this->record($table, $publicId);

            if (
                property_exists($record, 'is_active') &&
                !$record->is_active
            ) {
                $this->fail('Inactive content cannot be published.');
            }

            $sources = DB::table('agricultural_citations as c')
                ->join(
                    'scientific_sources as s',
                    's.id',
                    '=',
                    'c.scientific_source_id'
                )
                ->where('c.citable_type', $table)
                ->where('c.citable_id', $record->id)
                ->select('s.id', 's.verification_status')
                ->lockForUpdate()
                ->get();

            if (
                $sources->isEmpty() ||
                $sources->contains(
                    fn ($source) =>
                        $source->verification_status !== 'verified'
                )
            ) {
                $this->fail(
                    'All citations must reference verified scientific sources.'
                );
            }

            if (!empty($record->plant_species_id)) {
                $species = DB::table('plant_species')
                    ->where('id', $record->plant_species_id)
                    ->where('is_active', true)
                    ->where('publication_status', 'published')
                    ->lockForUpdate()
                    ->first();

                if (!$species) {
                    $this->fail('Parent species must be published.');
                }
            }

            if (!empty($record->plant_family_id)) {
                if (!DB::table('plant_families')
                    ->where('id', $record->plant_family_id)
                    ->where('is_active', true)
                    ->exists()) {
                    $this->fail('Parent family must be active.');
                }
            }

            if (!empty($record->plant_growing_profile_id)) {
                if (!DB::table('plant_growing_profiles')
                    ->where('id', $record->plant_growing_profile_id)
                    ->where('publication_status', 'published')
                    ->exists()) {
                    $this->fail('Growing profile must be published.');
                }
            }

            if (!empty($record->plant_health_condition_id)) {
                if (!DB::table('plant_health_conditions')
                    ->where('id', $record->plant_health_condition_id)
                    ->where('is_active', true)
                    ->where('publication_status', 'published')
                    ->exists()) {
                    $this->fail('Health condition must be published.');
                }
            }

            $values = [
                'publication_status' => 'published',
                'updated_at' => now(),
            ];

            if ($table === 'plant_species') {
                $values += [
                    'reviewed_by' => $actor,
                    'reviewed_at' => now(),
                    'published_at' => now(),
                ];
            }

            DB::table($table)
                ->where('id', $record->id)
                ->update($values);

            return DB::table($table)
                ->where('id', $record->id)
                ->first();
        }, 3);
    }

    public function unpublish(
        string $resource,
        string $publicId
    ): object {
        $table = $this->target($resource);

        return DB::transaction(function () use ($table, $publicId) {
            $record = $this->record($table, $publicId);

            $this->markDraft($table, $record->id);

            return DB::table($table)
                ->where('id', $record->id)
                ->first();
        }, 3);
    }

    private function markDraft(string $table, int $id): void
    {
        $values = [
            'publication_status' => 'draft',
            'updated_at' => now(),
        ];

        if ($table === 'plant_species') {
            $values += [
                'reviewed_by' => null,
                'reviewed_at' => null,
                'published_at' => null,
            ];
        }

        DB::table($table)
            ->where('id', $id)
            ->update($values);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'publication_status' => $message,
        ]);
    }
}
