<?php

namespace App\Modules\Agriculture\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class PlantHealthPackService
{
    public const TABLES = ['plant_health_conditions', 'plant_health_condition_species', 'scientific_sources', 'agricultural_citations'];

    private const ALIASES = [
        'cucurbit-powdery-mildew' => ['powdery-mildew', 'powdery-mildew-of-cucurbits'],
        'cucurbit-downy-mildew' => ['downy-mildew', 'downy-mildew-of-cucurbits'],
        'solanaceae-early-blight' => ['early-blight', 'tomato-early-blight', 'potato-early-blight'],
        'solanaceae-late-blight' => ['late-blight', 'tomato-late-blight', 'potato-late-blight'],
        'tomato-fusarium-wilt' => ['fusarium-wilt'],
        'tomato-pepper-bacterial-spot' => ['bacterial-spot', 'tomato-bacterial-spot', 'pepper-bacterial-spot'],
        'cole-crop-caterpillar-complex' => ['cabbage-worm', 'cabbageworm', 'caterpillars-on-cole-crops'],
    ];

    public function load(): array
    {
        return json_decode(file_get_contents(database_path('knowledge/mega51-health.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    private function validated(array $pack): array
    {
        $rules = [
            'version' => ['required', 'string', 'max:80'],
            'conditions' => ['required', 'array', 'min:1', 'max:100'],
            'conditions.*' => ['required', 'array:slug,scientific_name,name_ar,name_en,condition_type,description_ar,description_en,symptoms_ar,symptoms_en,causes_ar,causes_en,prevention_ar,prevention_en,source,hosts'],
            'conditions.*.slug' => ['required', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'distinct:ignore_case'],
            'conditions.*.scientific_name' => ['nullable', 'string', 'max:200'],
            'conditions.*.name_ar' => ['required', 'string', 'max:150'],
            'conditions.*.name_en' => ['required', 'string', 'max:150'],
            'conditions.*.condition_type' => ['required', Rule::in(['fungal', 'bacterial', 'viral', 'pest', 'nutrient_deficiency', 'environmental', 'other'])],
            'conditions.*.source' => ['required', 'array:url,title,publisher,source_type,language,accessed_on'],
            'conditions.*.source.url' => ['required', 'url:https', 'max:2000'],
            'conditions.*.source.title' => ['required', 'string', 'max:500'],
            'conditions.*.source.publisher' => ['required', 'string', 'max:200'],
            'conditions.*.source.source_type' => ['required', Rule::in(['university'])],
            'conditions.*.source.language' => ['required', Rule::in(['en'])],
            'conditions.*.source.accessed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'conditions.*.hosts' => ['required', 'array', 'min:1', 'max:20'],
            'conditions.*.hosts.*' => ['required', 'string', 'max:200'],
        ];
        foreach (['description', 'symptoms', 'causes', 'prevention'] as $field) {
            foreach (['ar', 'en'] as $language) {
                $rules['conditions.*.'.$field.'_'.$language] = ['required', 'string', 'max:20000'];
            }
        }
        $data = Validator::make($pack, $rules)->validate();
        foreach ($data['conditions'] as $i => $row) {
            $url = parse_url($row['source']['url']);
            if (($url['scheme'] ?? '') !== 'https' || ($url['host'] ?? '') !== 'extension.umn.edu'
                || isset($url['user']) || isset($url['pass']) || isset($url['port'])
                || count(array_unique(array_map('strtolower', $row['hosts']))) !== count($row['hosts'])) {
                throw ValidationException::withMessages(['conditions.'.$i => 'Unapproved reference URL or duplicated host.']);
            }
        }
        return $data;
    }

    private function inspect(array $row, bool $lock = false): array
    {
        $aliases = array_merge([$row['slug']], self::ALIASES[$row['slug']] ?? []);
        $query = DB::table('plant_health_conditions')
            ->where(function ($query) use ($row, $aliases) {
                $query->whereIn('slug', $aliases)->orWhere('name_en', $row['name_en'])->orWhere('name_ar', $row['name_ar']);
                if (!empty($row['scientific_name'])) {
                    $query->orWhere('scientific_name', $row['scientific_name']);
                }
            })->orderBy('id');
        $refs = DB::table('scientific_sources')->where('url', $row['source']['url'])->orderBy('id');
        $hosts = DB::table('plant_species')->whereIn('scientific_name', $row['hosts'])->where('is_active', true)->orderBy('id');
        if ($lock) {
            $query->lockForUpdate();
            $refs->lockForUpdate();
            $hosts->lockForUpdate();
        }
        $records = $query->get();
        $record = $records->first();
        $references = $refs->get();
        $reference = $references->first();
        $species = $hosts->get()->keyBy('scientific_name');
        $missing = array_values(array_diff($row['hosts'], $species->keys()->all()));
        $status = 'new';
        if ($record) {
            $status = $records->count() === 1 && $record->slug === $row['slug']
                && $record->condition_type === $row['condition_type']
                && $record->scientific_name === ($row['scientific_name'] ?? null)
                && $record->name_en === $row['name_en'] ? 'existing' : 'possible_existing';
        } elseif ($references->count() > 1 || ($reference && (
            $reference->title !== $row['source']['title'] || $reference->publisher !== $row['source']['publisher']
            || $reference->source_type !== 'university' || !in_array($reference->verification_status, ['pending', 'verified'], true)
        ))) {
            $status = 'reference_conflict';
        } elseif ($missing) {
            $status = 'host_unavailable';
        }
        return [$status, $record, $reference, $species, $missing];
    }

    public function report(?array $pack = null): array
    {
        $data = $this->validated($pack ?? $this->load());
        $rows = [];
        foreach ($data['conditions'] as $row) {
            [$status, $record, $source, $species, $missing] = $this->inspect($row);
            $linked = $record && $source && DB::table('agricultural_citations')->where([
                'citable_type' => 'plant_health_conditions', 'citable_id' => $record->id, 'scientific_source_id' => $source->id,
            ])->exists();
            $hostLinks = $record ? DB::table('plant_health_condition_species')->where('plant_health_condition_id', $record->id)
                ->whereIn('plant_species_id', $species->pluck('id')->all())->count() : 0;
            $rows[] = [
                'slug' => $row['slug'], 'name_en' => $row['name_en'], 'name_ar' => $row['name_ar'],
                'condition_type' => $row['condition_type'], 'status' => $status, 'publication_status' => $record?->publication_status,
                'condition_public_id' => $record?->public_id, 'reference_title' => $row['source']['title'],
                'reference_url' => $row['source']['url'], 'reference_status' => $source?->verification_status,
                'reference_linked' => (bool) $linked, 'hosts' => $row['hosts'], 'missing_hosts' => $missing, 'linked_hosts' => $hostLinks,
            ];
        }
        return ['version' => $data['version'], 'rows' => $rows];
    }

    public function apply(array $pack): array
    {
        $data = $this->validated($pack);
        return DB::transaction(function () use ($data) {
            $inserted = array_fill_keys(self::TABLES, 0);
            $skipped = [];
            foreach ($data['conditions'] as $row) {
                [$status, , $source, $species, $missing] = $this->inspect($row, true);
                if ($status !== 'new') {
                    $skipped[] = ['slug' => $row['slug'], 'reason' => $status, 'missing_hosts' => $missing];
                    continue;
                }
                $values = Arr::except($row, ['source', 'hosts']);
                $conditionId = DB::table('plant_health_conditions')->insertGetId($values + [
                    'public_id' => (string) Str::ulid(), 'publication_status' => 'draft', 'is_active' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $inserted['plant_health_conditions']++;
                if ($source) {
                    $sourceId = $source->id;
                } else {
                    $sourceId = DB::table('scientific_sources')->insertGetId($row['source'] + [
                        'public_id' => (string) Str::ulid(), 'verification_status' => 'pending',
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $inserted['scientific_sources']++;
                }
                DB::table('agricultural_citations')->insert([
                    'scientific_source_id' => $sourceId, 'citable_type' => 'plant_health_conditions', 'citable_id' => $conditionId,
                    'notes' => 'MEGA51 research candidate; verify diagnosis, hosts, local occurrence and regional applicability before publication.',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $inserted['agricultural_citations']++;
                foreach ($row['hosts'] as $host) {
                    DB::table('plant_health_condition_species')->insert([
                        'plant_health_condition_id' => $conditionId, 'plant_species_id' => $species[$host]->id,
                        'susceptibility' => null, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $inserted['plant_health_condition_species']++;
                }
            }
            return ['version' => $data['version'], 'inserted' => $inserted, 'skipped' => $skipped];
        }, 3);
    }
}
