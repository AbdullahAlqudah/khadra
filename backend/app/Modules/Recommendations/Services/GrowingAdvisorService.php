<?php

namespace App\Modules\Recommendations\Services;

use App\Modules\Recommendations\Models\GrowingAdvisorSession;
use App\Modules\Agriculture\Services\PublicEncyclopediaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GrowingAdvisorService
{
    public function __construct(
        private PlantCompatibilityEngine $engine,
        private PublicEncyclopediaService $encyclopedia
    ) {}

    public function recommend(array $input): array
    {
        $data = Validator::make($input, [
            'temperature_c' => [
                'nullable', 'numeric', 'between:-80,80',
            ],
            'soil_ph' => [
                'nullable', 'numeric', 'between:0,14',
            ],
            'sunlight_hours' => [
                'nullable', 'numeric', 'between:0,24',
            ],
            'humidity_percent' => [
                'nullable', 'numeric', 'between:0,100',
            ],
            'growing_environment' => [
                'required',
                Rule::in([
                    'outdoor', 'indoor', 'greenhouse',
                    'hydroponic', 'container',
                ]),
            ],
            'month' => [
                'nullable', 'integer', 'between:1,12',
            ],
            'country_code' => [
                'nullable', 'string', 'regex:/^[A-Z]{2}$/',
            ],
            'region' => [
                'nullable', 'string', 'max:150',
            ],
            'climate_zone_id' => [
                'nullable', 'integer',
                Rule::exists('climate_zones', 'id')
                    ->where('is_active', true),
            ],
            'soil_type_id' => [
                'nullable', 'integer',
                Rule::exists('soil_types', 'id')
                    ->where('is_active', true),
            ],
        ])->validate();

        $metricCount = count(array_filter([
            $data['temperature_c'] ?? null,
            $data['soil_ph'] ?? null,
            $data['sunlight_hours'] ?? null,
            $data['humidity_percent'] ?? null,
        ], fn ($value) => $value !== null));

        if ($metricCount < 2) {
            throw ValidationException::withMessages([
                'conditions' =>
                    'Provide at least two environmental measurements.',
            ]);
        }

        $query = DB::table('plant_growing_profiles as p')
            ->join(
                'plant_species as s',
                's.id',
                '=',
                'p.plant_species_id'
            )
            ->join(
                'plant_families as f',
                'f.id',
                '=',
                's.plant_family_id'
            )
            ->where('p.publication_status', 'published')
            ->where('s.publication_status', 'published')
            ->where('s.is_active', true)
            ->where('f.is_active', true)
            ->whereNull('p.plant_variety_id')
            ->where(
                'p.growing_environment',
                $data['growing_environment']
            );

        $this->requireVerifiedCitations(
            $query,
            'plant_growing_profiles',
            'p.id'
        );

        $this->requireVerifiedCitations(
            $query,
            'plant_species',
            's.id'
        );

        foreach ([
            'soil_type_id' => 'soil_types',
            'climate_zone_id' => 'climate_zones',
        ] as $field => $table) {

            $query->where(function ($query) use ($field, $table, $data) {
                $query->whereNull('p.'.$field);

                if (!empty($data[$field])) {
                    $query->orWhere(function ($query) use (
                        $field,
                        $table,
                        $data
                    ) {
                        $query->where('p.'.$field, $data[$field])
                            ->whereExists(function ($query) use (
                                $field,
                                $table
                            ) {
                                $query->selectRaw('1')
                                    ->from($table.' as ref')
                                    ->whereColumn('ref.id', 'p.'.$field)
                                    ->where('ref.is_active', true);
                            });
                    });
                }
            });
        }

        $results = [];

        $query->select([
            'p.*',
            's.public_id as species_public_id',
            's.slug',
            's.name_ar',
            's.name_en',
            's.scientific_name',
        ])
        ->orderBy('p.id')
        ->chunk(200, function ($profiles) use (&$results, $data) {

            foreach ($profiles as $profile) {
                $evaluation = $this->engine->evaluate(
                    $data,
                    $profile
                );

                if (
                    $evaluation['score'] === null ||
                    $evaluation['evaluated_metrics'] < 2 ||
                    $evaluation['coverage'] < 60
                ) {
                    continue;
                }

                $rank = round(
                    $evaluation['score'] *
                    $evaluation['coverage'] / 100,
                    1
                );

                $candidate = [
                    'plant_species_id' => $profile->plant_species_id,
                    'public_id' => $profile->species_public_id,
                    'profile_public_id' => $profile->public_id,
                    'slug' => $profile->slug,
                    'name_ar' => $profile->name_ar,
                    'name_en' => $profile->name_en,
                    'scientific_name' => $profile->scientific_name,
                    'ranking_score' => $rank,
                    'evaluation' => $evaluation,
                    'profile_id' => $profile->id,
                ];

                $key = $profile->plant_species_id;

                if (
                    !isset($results[$key]) ||
                    $results[$key]['ranking_score'] < $rank
                ) {
                    $results[$key] = $candidate;
                }
            }
        });

        $results = array_values($results);

        usort($results, fn ($a, $b) =>
            $b['ranking_score'] <=> $a['ranking_score']
        );

        $results = array_slice($results, 0, 20);

        $final = [];

        foreach ($results as $candidate) {

            try {
                $plant = $this->encyclopedia->show(
                    $candidate['slug']
                );
            } catch (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                continue;
            }

            if (!$plant['growing_profiles']->contains(
                fn ($profile) =>
                    (int) $profile->id === (int) $candidate['profile_id']
            )) {
                continue;
            }

            $candidate['season'] = $this->season(
                $plant['seasons'],
                $data
            );

            $candidate['references'] = DB::table(
                'agricultural_citations as c'
            )
                ->join(
                    'scientific_sources as s',
                    's.id',
                    '=',
                    'c.scientific_source_id'
                )
                ->where('c.citable_type', 'plant_growing_profiles')
                ->where('c.citable_id', $candidate['profile_id'])
                ->where('s.verification_status', 'verified')
                ->get([
                    's.title',
                    's.publisher',
                    's.url',
                    's.doi',
                    'c.page_reference',
                ])->all();

            if (!$candidate['references']) {
                continue;
            }

            unset($candidate['profile_id']);
            unset($candidate['plant_species_id']);

            $final[] = $candidate;
        }

        return [
            'engine_version' => PlantCompatibilityEngine::VERSION,
            'input' => $data,
            'recommendations' => $final,
            'notice' =>
                'Compatibility is a rule-based estimate, not a probability of successful cultivation.',
        ];
    }

    private function requireVerifiedCitations(
        $query,
        string $table,
        string $column
    ): void {
        $query->whereExists(function ($query) use ($table, $column) {
            $query->selectRaw('1')
                ->from('agricultural_citations as c')
                ->join(
                    'scientific_sources as src',
                    'src.id',
                    '=',
                    'c.scientific_source_id'
                )
                ->where('c.citable_type', $table)
                ->whereColumn('c.citable_id', $column)
                ->where('src.verification_status', 'verified');
        });

        $query->whereNotExists(function ($query) use ($table, $column) {
            $query->selectRaw('1')
                ->from('agricultural_citations as c')
                ->join(
                    'scientific_sources as src',
                    'src.id',
                    '=',
                    'c.scientific_source_id'
                )
                ->where('c.citable_type', $table)
                ->whereColumn('c.citable_id', $column)
                ->where('src.verification_status', '!=', 'verified');
        });
    }

    private function season($seasons, array $input): string
    {
        if (empty($input['month'])) {
            return 'unknown';
        }

        $applicable = $seasons->filter(function ($season) use ($input) {

            if (
                $season->growing_environment !==
                $input['growing_environment']
            ) {
                return false;
            }

            if (
                $season->country_code !== null &&
                $season->country_code !== ($input['country_code'] ?? null)
            ) {
                return false;
            }

            if (
                $season->region !== null &&
                $season->region !== ($input['region'] ?? null)
            ) {
                return false;
            }

            if (
                $season->climate_zone_id !== null &&
                (int) $season->climate_zone_id !==
                (int) ($input['climate_zone_id'] ?? 0)
            ) {
                return false;
            }

            return true;
        });

        if ($applicable->isEmpty()) {
            return 'unknown';
        }

        return $applicable->contains(fn ($season) =>
            $this->engine->monthInSeason(
                (int) $input['month'],
                (int) $season->planting_start_month,
                (int) $season->planting_end_month
            )
        ) ? 'in_season' : 'outside_season';
    }

    public function save(int $userId, array $input): GrowingAdvisorSession
    {
        $result = $this->recommend($input);

        return GrowingAdvisorSession::create([
            'user_id' => $userId,
            'input' => $result['input'],
            'recommendations' => $result['recommendations'],
            'engine_version' => $result['engine_version'],
        ]);
    }

    public function history(int $userId)
    {
        return GrowingAdvisorSession::query()
            ->where('user_id', $userId)
            ->latest('id')
            ->paginate(10);
    }

    public function show(int $userId, string $publicId)
    {
        return GrowingAdvisorSession::query()
            ->where('user_id', $userId)
            ->where('public_id', $publicId)
            ->firstOrFail();
    }
}