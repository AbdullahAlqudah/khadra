<?php

namespace App\Modules\Agriculture\Services;

use App\Modules\Agriculture\Models\PlantGrowingProfile;
use App\Modules\Agriculture\Models\PlantGrowingSeason;
use App\Modules\Agriculture\Models\PlantIrrigationProfile;
use App\Modules\Agriculture\Models\PlantNutritionProfile;
use App\Modules\Agriculture\Models\PlantTreatment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AgriculturalProfileService
{
    private const RESOURCES = [
        'growing-profiles' => PlantGrowingProfile::class,
        'seasons' => PlantGrowingSeason::class,
        'irrigation' => PlantIrrigationProfile::class,
        'nutrition' => PlantNutritionProfile::class,
        'treatments' => PlantTreatment::class,
    ];

    private function model(string $resource): Model
    {
        $class = self::RESOURCES[$resource] ?? null;

        abort_unless($class, 404);

        return new $class();
    }

    public function index(string $resource, array $input)
    {
        $filters = Validator::make($input, [
            'plant_species_id' => ['nullable', 'integer', 'min:1'],
            'publication_status' => [
                'nullable',
                Rule::in(['draft', 'published']),
            ],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ])->validate();

        $query = $this->model($resource)->newQuery()
            ->with('species:id,public_id,name_ar,name_en');

        if (!empty($filters['plant_species_id'])) {
            $query->where(
                'plant_species_id',
                $filters['plant_species_id']
            );
        }

        if (!empty($filters['publication_status'])) {
            $query->where(
                'publication_status',
                $filters['publication_status']
            );
        }

        return $query->latest('id')
            ->paginate($filters['per_page'] ?? 20);
    }

    public function show(
        string $resource,
        string $publicId
    ): Model {
        return $this->model($resource)
            ->newQuery()
            ->where('public_id', $publicId)
            ->with('species', 'citations.source')
            ->firstOrFail();
    }

    public function create(
        string $resource,
        array $input
    ): Model {
        return DB::transaction(function () use ($resource, $input) {
            $data = $this->validate($resource, $input);

            $model = $this->model($resource);
            $model->fill($data);
            $model->publication_status = 'draft';
            $model->save();

            return $model->refresh();
        }, 3);
    }

    public function update(
        string $resource,
        string $publicId,
        array $input
    ): Model {
        return DB::transaction(function () use (
            $resource,
            $publicId,
            $input
        ) {
            $model = $this->model($resource)
                ->newQuery()
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->firstOrFail();

            $data = $this->validate($resource, $input);

            if (
                (int) $model->plant_species_id !==
                (int) ($data['plant_species_id'] ?? 0)
            ) {
                throw ValidationException::withMessages([
                    'plant_species_id' =>
                        'The parent species cannot be changed.',
                ]);
            }

            $model->fill($data);

            if ($model->isDirty()) {
                $model->publication_status = 'draft';
            }

            $model->save();

            return $model->refresh();
        }, 3);
    }

    private function validate(
        string $resource,
        array $input
    ): array {
        $species = [
            'required',
            'integer',
            Rule::exists('plant_species', 'id')
                ->where('is_active', true),
        ];

        $notes = [
            'notes_ar' => ['nullable', 'string', 'max:10000'],
            'notes_en' => ['nullable', 'string', 'max:10000'],
        ];

        $instructions = [
            'instructions_ar' => ['nullable', 'string', 'max:10000'],
            'instructions_en' => ['nullable', 'string', 'max:10000'],
        ];

        $environment = [
            'required',
            Rule::in([
                'outdoor',
                'indoor',
                'greenhouse',
                'hydroponic',
                'container',
            ]),
        ];

        $rules = match ($resource) {
            'growing-profiles' => $notes + [
                'plant_species_id' => $species,
                'plant_variety_id' => [
                    'nullable', 'integer',
                    Rule::exists('plant_varieties', 'id')
                        ->where('is_active', true),
                ],
                'soil_type_id' => [
                    'nullable', 'integer',
                    Rule::exists('soil_types', 'id')
                        ->where('is_active', true),
                ],
                'climate_zone_id' => [
                    'nullable', 'integer',
                    Rule::exists('climate_zones', 'id')
                        ->where('is_active', true),
                ],
                'growing_environment' => $environment,
                'temperature_min_c' => [
                    'nullable', 'numeric', 'between:-80,80',
                ],
                'temperature_max_c' => [
                    'nullable', 'numeric', 'between:-80,80',
                ],
                'temperature_optimal_c' => [
                    'nullable', 'numeric', 'between:-80,80',
                ],
                'soil_ph_min' => [
                    'nullable', 'numeric', 'between:0,14',
                ],
                'soil_ph_max' => [
                    'nullable', 'numeric', 'between:0,14',
                ],
                'humidity_min_percent' => [
                    'nullable', 'numeric', 'between:0,100',
                ],
                'humidity_max_percent' => [
                    'nullable', 'numeric', 'between:0,100',
                ],
                'sunlight_hours_min' => [
                    'nullable', 'numeric', 'between:0,24',
                ],
                'sunlight_hours_max' => [
                    'nullable', 'numeric', 'between:0,24',
                ],
                'plant_spacing_cm' => [
                    'nullable', 'integer', 'min:1', 'max:100000',
                ],
                'row_spacing_cm' => [
                    'nullable', 'integer', 'min:1', 'max:100000',
                ],
                'requires_good_drainage' => ['nullable', 'boolean'],
                'frost_tolerant' => ['nullable', 'boolean'],
            ],

            'seasons' => $notes + [
                'plant_species_id' => $species,
                'climate_zone_id' => [
                    'nullable', 'integer',
                    Rule::exists('climate_zones', 'id')
                        ->where('is_active', true),
                ],
                'country_code' => [
                    'nullable', 'string', 'size:2',
                    'regex:/^[A-Z]{2}$/',
                ],
                'region' => ['nullable', 'string', 'max:150'],
                'growing_environment' => $environment,
                'planting_start_month' => [
                    'required', 'integer', 'between:1,12',
                ],
                'planting_end_month' => [
                    'required', 'integer', 'between:1,12',
                ],
                'harvest_start_month' => [
                    'nullable', 'required_with:harvest_end_month',
                    'integer', 'between:1,12',
                ],
                'harvest_end_month' => [
                    'nullable', 'required_with:harvest_start_month',
                    'integer', 'between:1,12',
                ],
            ],

            'irrigation' => $instructions + [
                'plant_species_id' => $species,
                'plant_growing_profile_id' => [
                    'nullable', 'integer',
                    'exists:plant_growing_profiles,id',
                ],
                'growth_stage' => [
                    'required', 'string', 'max:50',
                ],
                'irrigation_method' => [
                    'nullable', 'string', 'max:50',
                ],
                'crop_coefficient' => [
                    'nullable', 'numeric', 'between:0,5',
                ],
                'water_min_mm_per_day' => [
                    'nullable', 'numeric', 'between:0,1000',
                ],
                'water_max_mm_per_day' => [
                    'nullable', 'numeric', 'between:0,1000',
                ],
            ],

            'nutrition' => $instructions + [
                'plant_species_id' => $species,
                'plant_growing_profile_id' => [
                    'nullable', 'integer',
                    'exists:plant_growing_profiles,id',
                ],
                'growth_stage' => [
                    'required', 'string', 'max:50',
                ],
                'nitrogen_kg_per_hectare' => [
                    'nullable', 'numeric', 'between:0,10000',
                ],
                'phosphorus_p2o5_kg_per_hectare' => [
                    'nullable', 'numeric', 'between:0,10000',
                ],
                'potassium_k2o_kg_per_hectare' => [
                    'nullable', 'numeric', 'between:0,10000',
                ],
            ],

            'treatments' => $instructions + [
                'plant_species_id' => [
                    'nullable', 'integer',
                    Rule::exists('plant_species', 'id')
                        ->where('is_active', true),
                ],
                'plant_health_condition_id' => [
                    'required', 'integer',
                    Rule::exists('plant_health_conditions', 'id')
                        ->where('is_active', true),
                ],
                'treatment_type' => [
                    'required',
                    Rule::in([
                        'cultural',
                        'biological',
                        'mechanical',
                        'chemical',
                        'preventive',
                        'other',
                    ]),
                ],
                'name_ar' => ['required', 'string', 'max:150'],
                'name_en' => ['required', 'string', 'max:150'],
                'warnings_ar' => ['nullable', 'string', 'max:10000'],
                'warnings_en' => ['nullable', 'string', 'max:10000'],
                'requires_specialist' => ['required', 'boolean'],
            ],

            default => abort(404),
        };

        $data = Validator::make($input, $rules)->validate();

        foreach ($rules as $field => $fieldRules) {
            if (
                !array_key_exists($field, $data) &&
                in_array('nullable', $fieldRules, true)
            ) {
                $data[$field] = null;
            }
        }

        foreach ([
            ['temperature_min_c', 'temperature_max_c'],
            ['soil_ph_min', 'soil_ph_max'],
            ['humidity_min_percent', 'humidity_max_percent'],
            ['sunlight_hours_min', 'sunlight_hours_max'],
            ['water_min_mm_per_day', 'water_max_mm_per_day'],
        ] as [$min, $max]) {
            if (
                isset($data[$min], $data[$max]) &&
                $data[$min] > $data[$max]
            ) {
                throw ValidationException::withMessages([
                    $max => 'Maximum must be greater than or equal to minimum.',
                ]);
            }
        }

        if (isset($data['temperature_optimal_c'])) {
            $optimal = $data['temperature_optimal_c'];

            if (
                (isset($data['temperature_min_c']) &&
                    $optimal < $data['temperature_min_c']) ||
                (isset($data['temperature_max_c']) &&
                    $optimal > $data['temperature_max_c'])
            ) {
                throw ValidationException::withMessages([
                    'temperature_optimal_c' =>
                        'Optimal temperature is outside the range.',
                ]);
            }
        }

        if (!empty($data['plant_variety_id'])) {
            $valid = DB::table('plant_varieties')
                ->where('id', $data['plant_variety_id'])
                ->where('plant_species_id', $data['plant_species_id'])
                ->exists();

            if (!$valid) {
                throw ValidationException::withMessages([
                    'plant_variety_id' =>
                        'Variety does not belong to the selected species.',
                ]);
            }
        }

        if (!empty($data['plant_growing_profile_id'])) {
            $valid = DB::table('plant_growing_profiles')
                ->where('id', $data['plant_growing_profile_id'])
                ->where('plant_species_id', $data['plant_species_id'])
                ->exists();

            if (!$valid) {
                throw ValidationException::withMessages([
                    'plant_growing_profile_id' =>
                        'Growing profile belongs to another species.',
                ]);
            }
        }

        if (
            $resource === 'treatments' &&
            $data['treatment_type'] === 'chemical'
        ) {
            $data['requires_specialist'] = true;
        }

        if (
            $resource === 'treatments' &&
            !empty($data['plant_species_id'])
        ) {
            $valid = DB::table('plant_health_condition_species')
                ->where(
                    'plant_health_condition_id',
                    $data['plant_health_condition_id']
                )
                ->where('plant_species_id', $data['plant_species_id'])
                ->exists();

            if (!$valid) {
                throw ValidationException::withMessages([
                    'plant_species_id' =>
                        'Condition is not linked to this species.',
                ]);
            }
        }

        return $data;
    }
}
