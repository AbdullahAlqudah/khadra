<?php

namespace App\Modules\Agriculture\Services;

use App\Modules\Agriculture\Models\PlantFamily;
use App\Modules\Agriculture\Models\PlantSpecies;
use App\Modules\Agriculture\Models\PlantVariety;
use App\Modules\Agriculture\Models\SoilType;
use App\Modules\Agriculture\Models\ClimateZone;
use App\Modules\Agriculture\Models\PlantHealthCondition;
use App\Modules\Agriculture\Models\ScientificSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AgriculturalKnowledgeService
{
    private const RESOURCES = [
        'families' => PlantFamily::class,
        'species' => PlantSpecies::class,
        'varieties' => PlantVariety::class,
        'soils' => SoilType::class,
        'climates' => ClimateZone::class,
        'conditions' => PlantHealthCondition::class,
        'sources' => ScientificSource::class,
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
            'search' => ['nullable', 'string', 'max:150'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ])->validate();

        $query = $this->model($resource)->newQuery();

        if (!empty($filters['search'])) {
            $search = '%'.$filters['search'].'%';

            $query->where(function ($query) use ($resource, $search) {
                if ($resource === 'sources') {
                    $query->where('title', 'like', $search)
                        ->orWhere('publisher', 'like', $search);
                } else {
                    $query->where('name_ar', 'like', $search)
                        ->orWhere('name_en', 'like', $search);

                    if (in_array($resource, ['families', 'species', 'conditions'], true)) {
                        $query->orWhere('scientific_name', 'like', $search);
                    }

                    if ($resource === 'varieties') {
                        $query->orWhere('cultivar_name', 'like', $search);
                    }
                }
            });
        }

        return $query->latest('id')
            ->paginate($filters['per_page'] ?? 20);
    }

    public function show(string $resource, string $publicId): Model
    {
        return $this->model($resource)
            ->newQuery()
            ->where('public_id', $publicId)
            ->firstOrFail();
    }

    public function create(string $resource, array $input): Model
    {
        return DB::transaction(function () use ($resource, $input) {
            $model = $this->model($resource);

            $data = Validator::make(
                $input,
                $this->rules($resource)
            )->validate();

            $model->fill($data);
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

            $data = Validator::make(
                $input,
                $this->rules($resource, $model)
            )->validate();

            $model->fill($data);

            if (in_array($resource, ['species', 'conditions'], true)
                && $model->isDirty()) {
                $model->publication_status = 'draft';
            }

            if ($resource === 'species' && $model->isDirty()) {
                $model->reviewed_by = null;
                $model->reviewed_at = null;
                $model->published_at = null;
            }

            if ($resource === 'sources' && $model->isDirty()) {
                $model->verification_status = 'pending';
                $model->verified_by = null;
                $model->verified_at = null;
            }

            $model->save();

            return $model->refresh();
        }, 3);
    }

    public function setActive(
        string $resource,
        string $publicId,
        bool $active
    ): Model {
        abort_if($resource === 'sources', 422);

        return DB::transaction(function () use (
            $resource,
            $publicId,
            $active
        ) {
            $model = $this->model($resource)
                ->newQuery()
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->firstOrFail();

            $model->is_active = $active;
            $model->save();

            return $model->refresh();
        }, 3);
    }

    public function publicSpecies(array $input)
    {
        $filters = Validator::make($input, [
            'search' => ['nullable', 'string', 'max:150'],
            'plant_type' => ['nullable', 'string', 'max:40'],
            'page' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        $query = $this->publicSpeciesQuery();

        if (!empty($filters['search'])) {
            $search = '%'.$filters['search'].'%';

            $query->where(function ($query) use ($search) {
                $query->where('name_ar', 'like', $search)
                    ->orWhere('name_en', 'like', $search)
                    ->orWhere('scientific_name', 'like', $search);
            });
        }

        if (!empty($filters['plant_type'])) {
            $query->where('plant_type', $filters['plant_type']);
        }

        return $query->orderBy('name_en')->paginate(20);
    }

    public function publicSpeciesDetails(string $slug): Model
    {
        return $this->publicSpeciesQuery()
            ->where('slug', $slug)
            ->firstOrFail();
    }

    private function publicSpeciesQuery()
    {
        return PlantSpecies::query()
            ->published()
            ->where('is_active', true)
            ->whereHas('family', fn ($query) =>
                $query->where('is_active', true)
            )
            ->whereHas('citations.source', fn ($query) =>
                $query->where('verification_status', 'verified')
            )
            ->whereDoesntHave('citations.source', fn ($query) =>
                $query->where('verification_status', '!=', 'verified')
            )
            ->select([
                'id',
                'public_id',
                'plant_family_id',
                'slug',
                'scientific_name',
                'name_ar',
                'name_en',
                'plant_type',
                'life_cycle',
                'description_ar',
                'description_en',
                'published_at',
            ])
            ->with('family:id,public_id,name_ar,name_en,scientific_name');
    }

    private function unique(
        string $table,
        string $column,
        ?Model $model
    ) {
        $rule = Rule::unique($table, $column);

        return $model
            ? $rule->ignore($model->getKey())
            : $rule;
    }

    private function rules(
        string $resource,
        ?Model $model = null
    ): array {
        $names = [
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'description_ar' => ['nullable', 'string', 'max:20000'],
            'description_en' => ['nullable', 'string', 'max:20000'],
        ];

        return match ($resource) {
            'families' => $names + [
                'scientific_name' => [
                    'required', 'string', 'max:150',
                    $this->unique(
                        'plant_families',
                        'scientific_name',
                        $model
                    ),
                ],
            ],

            'species' => $names + [
                'plant_family_id' => [
                    'required', 'integer',
                    Rule::exists('plant_families', 'id')
                        ->where('is_active', true),
                ],
                'scientific_name' => [
                    'required', 'string', 'max:200',
                    $this->unique(
                        'plant_species',
                        'scientific_name',
                        $model
                    ),
                ],
                'slug' => [
                    'required', 'string', 'max:150',
                    'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                    $this->unique('plant_species', 'slug', $model),
                ],
                'plant_type' => [
                    'required',
                    Rule::in([
                        'vegetable', 'fruit', 'herb',
                        'tree', 'flower', 'field_crop',
                        'ornamental', 'succulent', 'other',
                    ]),
                ],
                'life_cycle' => [
                    'nullable',
                    Rule::in(['annual', 'biennial', 'perennial']),
                ],
            ],

            'varieties' => $names + [
                'plant_species_id' => [
                    'required', 'integer',
                    Rule::exists('plant_species', 'id')
                        ->where('is_active', true),
                    function ($attribute, $value, $fail) use ($model) {
                        if ($model &&
                            (int) $model->plant_species_id !== (int) $value) {
                            $fail('The parent species cannot be changed.');
                        }
                    },
                ],
                'cultivar_name' => [
                    'required', 'string', 'max:150',
                    function ($attribute, $value, $fail) use ($model) {
                        $query = PlantVariety::query()
                            ->where('plant_species_id', request('plant_species_id'))
                            ->where('cultivar_name', $value);

                        if ($model) {
                            $query->where('id', '!=', $model->getKey());
                        }

                        if ($query->exists()) {
                            $fail('This cultivar already exists.');
                        }
                    },
                ],
                'maturity_days' => [
                    'nullable', 'integer', 'min:1', 'max:65535',
                ],
            ],

            'soils' => $names + [
                'code' => [
                    'required', 'string', 'max:50',
                    $this->unique('soil_types', 'code', $model),
                ],
            ],

            'climates' => $names + [
                'code' => [
                    'required', 'string', 'max:50',
                    $this->unique('climate_zones', 'code', $model),
                ],
                'classification_system' => [
                    'nullable', 'string', 'max:50',
                ],
            ],

            'conditions' => $names + [
                'slug' => [
                    'required', 'string', 'max:150',
                    'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                    $this->unique(
                        'plant_health_conditions',
                        'slug',
                        $model
                    ),
                ],
                'scientific_name' => [
                    'nullable', 'string', 'max:200',
                ],
                'condition_type' => [
                    'required',
                    Rule::in([
                        'fungal', 'bacterial', 'viral',
                        'pest', 'nutrient_deficiency',
                        'environmental', 'other',
                    ]),
                ],
                'severity' => [
                    'nullable',
                    Rule::in(['low', 'moderate', 'high', 'critical']),
                ],
                'symptoms_ar' => ['nullable', 'string', 'max:20000'],
                'symptoms_en' => ['nullable', 'string', 'max:20000'],
                'causes_ar' => ['nullable', 'string', 'max:20000'],
                'causes_en' => ['nullable', 'string', 'max:20000'],
                'prevention_ar' => ['nullable', 'string', 'max:20000'],
                'prevention_en' => ['nullable', 'string', 'max:20000'],
            ],

            'sources' => [
                'title' => ['required', 'string', 'max:500'],
                'publisher' => ['nullable', 'string', 'max:200'],
                'authors' => ['nullable', 'string', 'max:5000'],
                'source_type' => [
                    'required',
                    Rule::in([
                        'research_paper', 'book', 'government',
                        'university', 'international_organization',
                        'technical_report', 'other',
                    ]),
                ],
                'language' => ['nullable', 'string', 'max:10'],
                'url' => ['nullable', 'url:http,https', 'max:2000'],
                'doi' => [
                    'nullable', 'string', 'max:255',
                    $this->unique('scientific_sources', 'doi', $model),
                ],
                'published_on' => [
                    'nullable', 'date', 'before_or_equal:today',
                ],
                'accessed_on' => [
                    'nullable', 'date', 'before_or_equal:today',
                ],
            ],

            default => abort(404),
        };
    }
}
