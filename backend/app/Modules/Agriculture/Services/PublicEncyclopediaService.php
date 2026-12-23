<?php

namespace App\Modules\Agriculture\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PublicEncyclopediaService
{
    private function published(string $table)
    {
        return DB::table($table.' as p')
            ->where('p.publication_status', 'published')
            ->whereExists(function ($query) use ($table) {
                $query->selectRaw('1')
                    ->from('agricultural_citations as c')
                    ->join(
                        'scientific_sources as s',
                        's.id',
                        '=',
                        'c.scientific_source_id'
                    )
                    ->where('c.citable_type', $table)
                    ->whereColumn('c.citable_id', 'p.id')
                    ->where('s.verification_status', 'verified');
            })
            ->whereNotExists(function ($query) use ($table) {
                $query->selectRaw('1')
                    ->from('agricultural_citations as c')
                    ->join(
                        'scientific_sources as s',
                        's.id',
                        '=',
                        'c.scientific_source_id'
                    )
                    ->where('c.citable_type', $table)
                    ->whereColumn('c.citable_id', 'p.id')
                    ->where('s.verification_status', '!=', 'verified');
            });
    }

    public function speciesQuery()
    {
        return $this->published('plant_species')
            ->join(
                'plant_families as f',
                'f.id',
                '=',
                'p.plant_family_id'
            )
            ->where('p.is_active', true)
            ->where('f.is_active', true)
            ->select([
                'p.id',
                'p.public_id',
                'p.slug',
                'p.name_ar',
                'p.name_en',
                'p.scientific_name',
                'p.plant_type',
                'p.life_cycle',
                'p.description_ar',
                'p.description_en',
                'f.name_ar as family_ar',
                'f.name_en as family_en',
            ]);
    }

    public function index(array $input)
    {
        $data = Validator::make($input, [
            'search' => ['nullable', 'string', 'max:150'],
            'plant_type' => ['nullable', 'string', 'max:40'],
            'page' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        $query = $this->speciesQuery();

        if (!empty($data['search'])) {
            $search = '%'.$data['search'].'%';

            $query->where(function ($query) use ($search) {
                $query->where('p.name_ar', 'like', $search)
                    ->orWhere('p.name_en', 'like', $search)
                    ->orWhere('p.scientific_name', 'like', $search);
            });
        }

        if (!empty($data['plant_type'])) {
            $query->where('p.plant_type', $data['plant_type']);
        }

        $plants = $query->orderBy('p.name_en')->orderBy('p.id')->paginate(24);
        app(\App\Modules\Commerce\Services\CatalogImageService::class)->attach('plant', $plants->items());
        return $plants;
    }

    public function show(string $slug): array
    {
        $species = $this->speciesQuery()
            ->where('p.slug', $slug)
            ->first();

        abort_unless($species, 404);
        app(\App\Modules\Commerce\Services\CatalogImageService::class)->attach('plant', [$species], true);

        $profiles = $this->published('plant_growing_profiles')
            ->where('p.plant_species_id', $species->id)
            ->where(function ($query) {
                $query->whereNull('p.plant_variety_id')
                    ->orWhereExists(function ($query) {
                        $query->selectRaw('1')
                            ->from('plant_varieties as v')
                            ->whereColumn('v.id', 'p.plant_variety_id')
                            ->whereColumn(
                                'v.plant_species_id',
                                'p.plant_species_id'
                            )
                            ->where('v.is_active', true);
                    });
            })
            ->where(function ($query) {
                $query->whereNull('p.soil_type_id')
                    ->orWhereExists(function ($query) {
                        $query->selectRaw('1')
                            ->from('soil_types as s')
                            ->whereColumn('s.id', 'p.soil_type_id')
                            ->where('s.is_active', true);
                    });
            })
            ->where(function ($query) {
                $query->whereNull('p.climate_zone_id')
                    ->orWhereExists(function ($query) {
                        $query->selectRaw('1')
                            ->from('climate_zones as c')
                            ->whereColumn('c.id', 'p.climate_zone_id')
                            ->where('c.is_active', true);
                    });
            })
            ->select('p.*')
            ->get();

        $seasons = $this->published('plant_growing_seasons')
            ->where('p.plant_species_id', $species->id)
            ->where(function ($query) {
                $query->whereNull('p.climate_zone_id')
                    ->orWhereExists(function ($query) {
                        $query->selectRaw('1')
                            ->from('climate_zones as c')
                            ->whereColumn('c.id', 'p.climate_zone_id')
                            ->where('c.is_active', true);
                    });
            })
            ->select('p.*')
            ->get();

        $profileIds = $profiles->pluck('id')->all();

        $irrigation = $this->published('plant_irrigation_profiles')
            ->where('p.plant_species_id', $species->id)
            ->where(function ($query) use ($profileIds) {
                $query->whereNull('p.plant_growing_profile_id')
                    ->orWhereIn('p.plant_growing_profile_id', $profileIds);
            })
            ->select('p.*')
            ->get();

        $nutrition = $this->published('plant_nutrition_profiles')
            ->where('p.plant_species_id', $species->id)
            ->where(function ($query) use ($profileIds) {
                $query->whereNull('p.plant_growing_profile_id')
                    ->orWhereIn('p.plant_growing_profile_id', $profileIds);
            })
            ->select('p.*')
            ->get();

        $conditions = $this->published('plant_health_conditions')
            ->join(
                'plant_health_condition_species as cs',
                'cs.plant_health_condition_id',
                '=',
                'p.id'
            )
            ->where('cs.plant_species_id', $species->id)
            ->where('p.is_active', true)
            ->select('p.*', 'cs.susceptibility')
            ->get();

        $treatments = $this->published('plant_treatments')
            ->whereIn(
                'p.plant_health_condition_id',
                $conditions->pluck('id')->all()
            )
            ->where(function ($query) use ($species) {
                $query->whereNull('p.plant_species_id')
                    ->orWhere('p.plant_species_id', $species->id);
            })
            ->where('p.requires_specialist', false)
            ->where('p.treatment_type', '!=', 'chemical')
            ->select('p.*')
            ->get();

        $referenceGroups = [
            'growing_profiles' => ['plant_growing_profiles', $profiles],
            'seasons' => ['plant_growing_seasons', $seasons],
            'irrigation' => ['plant_irrigation_profiles', $irrigation],
            'nutrition' => ['plant_nutrition_profiles', $nutrition],
            'conditions' => ['plant_health_conditions', $conditions],
            'treatments' => ['plant_treatments', $treatments],
        ];

        foreach ($referenceGroups as [$table, $records]) {
            $references = $this->referencesForRecords(
                $table,
                $records->pluck('id')->all()
            );

            foreach ($records as $record) {
                $record->references = $references
                    ->get($record->id, collect())
                    ->values();

                unset($record->reviewed_by);
                unset($record->verified_by);
            }
        }

        return [
            'species' => $species,

            'varieties' => DB::table('plant_varieties')
                ->where('plant_species_id', $species->id)
                ->where('is_active', true)
                ->get([
                    'public_id',
                    'name_ar',
                    'name_en',
                    'cultivar_name',
                ]),

            'growing_profiles' => $profiles,
            'seasons' => $seasons,
            'irrigation' => $irrigation,
            'nutrition' => $nutrition,
            'conditions' => $conditions,
            'treatments' => $treatments,

            'references' => $this->references(
                'plant_species',
                $species->id
            ),
        ];
    }

    private function referencesForRecords(
        string $table,
        array $ids
    ) {
        if ($ids === []) {
            return collect();
        }

        return DB::table('agricultural_citations as c')
            ->join(
                'scientific_sources as s',
                's.id',
                '=',
                'c.scientific_source_id'
            )
            ->where('c.citable_type', $table)
            ->whereIn('c.citable_id', $ids)
            ->where('s.verification_status', 'verified')
            ->orderBy('s.title')
            ->orderBy('c.id')
            ->get([
                'c.citable_id',
                's.public_id',
                's.title',
                's.publisher',
                's.authors',
                's.url',
                's.doi',
                's.published_on',
                'c.page_reference',
            ])
            ->groupBy('citable_id')
            ->map(function ($records) {
                return $records->map(function ($record) {
                    unset($record->citable_id);

                    return $record;
                });
            });
    }

    private function references(string $table, int $id)
    {
        return DB::table('agricultural_citations as c')
            ->join(
                'scientific_sources as s',
                's.id',
                '=',
                'c.scientific_source_id'
            )
            ->where('c.citable_type', $table)
            ->where('c.citable_id', $id)
            ->where('s.verification_status', 'verified')
            ->get([
                's.title',
                's.publisher',
                's.url',
                's.doi',
                's.published_on',
                'c.page_reference',
            ]);
    }
}
