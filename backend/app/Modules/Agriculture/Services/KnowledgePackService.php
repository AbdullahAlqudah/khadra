<?php

namespace App\Modules\Agriculture\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class KnowledgePackService
{
    public const TABLES = ['plant_families', 'plant_species', 'scientific_sources', 'plant_growing_profiles', 'plant_irrigation_profiles', 'agricultural_citations'];

    public function load(): array
    {
        return json_decode(file_get_contents(database_path('knowledge/mega49.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    private function validated(array $pack): array
    {
        $data = Validator::make($pack, [
            'version' => ['required', 'string', 'max:80'],
            'plants' => ['required', 'array', 'min:1', 'max:100'],
            'plants.*' => ['required', 'array:scientific_name,slug,name_ar,name_en,family,plant_type,life_cycle,description_ar,description_en,source,profile,irrigation'],
            'plants.*.scientific_name' => ['required', 'string', 'max:200', 'distinct:ignore_case'],
            'plants.*.slug' => ['required', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'distinct:ignore_case'],
            'plants.*.name_ar' => ['required', 'string', 'max:150'],
            'plants.*.name_en' => ['required', 'string', 'max:150'],
            'plants.*.family' => ['required', 'array:scientific_name,name_ar,name_en'],
            'plants.*.family.scientific_name' => ['required', 'string', 'max:150'],
            'plants.*.family.name_ar' => ['required', 'string', 'max:150'],
            'plants.*.family.name_en' => ['required', 'string', 'max:150'],
            'plants.*.plant_type' => ['required', Rule::in(['vegetable','fruit','herb','tree','flower','field_crop','ornamental','succulent','other'])],
            'plants.*.life_cycle' => ['nullable', Rule::in(['annual','biennial','perennial'])],
            'plants.*.description_ar' => ['required','string','max:20000'],
            'plants.*.description_en' => ['required','string','max:20000'],
            'plants.*.source' => ['required','array:url,title,publisher,source_type,language,accessed_on'],
            'plants.*.source.url' => ['required','url:https','max:2000'],
            'plants.*.source.title' => ['required','string','max:500'],
            'plants.*.source.publisher' => ['required','string','max:200'],
            'plants.*.source.source_type' => ['required',Rule::in(['university'])],
            'plants.*.source.language' => ['required',Rule::in(['en'])],
            'plants.*.source.accessed_on' => ['required','date_format:Y-m-d','before_or_equal:today'],
            'plants.*.profile' => ['nullable','array:growing_environment,notes_ar,notes_en,soil_ph_min,soil_ph_max,sunlight_hours_min,requires_good_drainage'],
            'plants.*.profile.growing_environment' => ['required_with:plants.*.profile',Rule::in(['outdoor'])],
            'plants.*.profile.notes_ar' => ['required_with:plants.*.profile','string','max:20000'],
            'plants.*.profile.notes_en' => ['required_with:plants.*.profile','string','max:20000'],
            'plants.*.profile.soil_ph_min' => ['nullable','numeric','between:0,14'],
            'plants.*.profile.soil_ph_max' => ['nullable','numeric','between:0,14'],
            'plants.*.profile.sunlight_hours_min' => ['nullable','numeric','between:0,24'],
            'plants.*.profile.requires_good_drainage' => ['nullable','boolean'],
            'plants.*.irrigation' => ['nullable','array:growth_stage,instructions_ar,instructions_en'],
            'plants.*.irrigation.growth_stage' => ['required_with:plants.*.irrigation',Rule::in(['vegetative'])],
            'plants.*.irrigation.instructions_ar' => ['required_with:plants.*.irrigation','string','max:20000'],
            'plants.*.irrigation.instructions_en' => ['required_with:plants.*.irrigation','string','max:20000'],
        ])->validate();

        foreach ($data['plants'] as $index => $plant) {
            $host = strtolower((string) parse_url($plant['source']['url'], PHP_URL_HOST));
            if (!in_array($host, ['extension.umn.edu', 'plants.ces.ncsu.edu'], true)) {
                throw ValidationException::withMessages(["plants.$index.source.url" => 'Reference domain is not in the pack allowlist.']);
            }
            $profile = $plant['profile'] ?? null;
            $lo = $profile['soil_ph_min'] ?? null;
            $hi = $profile['soil_ph_max'] ?? null;
            if (($lo === null) !== ($hi === null) || ($lo !== null && $lo > $hi)
                || (!empty($plant['irrigation']) && !$profile)) {
                throw ValidationException::withMessages(["plants.$index.profile" => 'Inconsistent growing or irrigation profile.']);
            }
        }

        return $data;
    }

    private function inspect(array $plant, bool $lock = false): array
    {
        $speciesQuery = DB::table('plant_species')->where(function ($query) use ($plant) {
            $query->where('scientific_name', $plant['scientific_name'])->orWhere('slug', $plant['slug']);
        })->orderBy('id');
        $familyQuery = DB::table('plant_families')->where('scientific_name', $plant['family']['scientific_name']);
        $sourceQuery = DB::table('scientific_sources')->where('url', $plant['source']['url'])->orderBy('id');
        if ($lock) {
            $speciesQuery->lockForUpdate(); $familyQuery->lockForUpdate(); $sourceQuery->lockForUpdate();
        }
        $species = $speciesQuery->first();
        $family = $familyQuery->first();
        $sources = $sourceQuery->get();
        $source = $sources->first();
        $status = 'new';
        if ($species) {
            $status = $species->scientific_name === $plant['scientific_name'] && $species->slug === $plant['slug']
                ? 'existing' : 'identity_conflict';
            // Existing records are never updated, even if draft or lacking citations.
        } elseif ($family && !$family->is_active) {
            $status = 'inactive_family';
        } elseif ($sources->count() > 1 || ($source && ($source->title !== $plant['source']['title']
            || $source->publisher !== $plant['source']['publisher']
            || !in_array($source->verification_status, ['pending','verified'], true)))) {
            $status = 'reference_conflict';
        }
        return [$status, $species, $family, $source];
    }

    public function report(?array $pack = null): array
    {
        $data = $this->validated($pack ?? $this->load());
        $rows = [];
        foreach ($data['plants'] as $plant) {
            [$status, $species, , $source] = $this->inspect($plant);
            $linked = $species && $source && DB::table('agricultural_citations')
                ->where('citable_type','plant_species')->where('citable_id',$species->id)
                ->where('scientific_source_id',$source->id)->exists();
            $rows[] = [
                'scientific_name'=>$plant['scientific_name'], 'name_ar'=>$plant['name_ar'], 'name_en'=>$plant['name_en'],
                'status'=>$status, 'species_public_id'=>$species?->public_id, 'publication_status'=>$species?->publication_status,
                'reference_title'=>$plant['source']['title'], 'reference_url'=>$plant['source']['url'],
                'reference_status'=>$source?->verification_status, 'reference_linked'=>(bool) $linked,
                'profile_in_pack'=>!empty($plant['profile']), 'irrigation_in_pack'=>!empty($plant['irrigation']),
            ];
        }
        return ['version'=>$data['version'],'rows'=>$rows];
    }

    public function apply(array $pack): array
    {
        $data = $this->validated($pack);
        return DB::transaction(function () use ($data) {
            $inserted = array_fill_keys(self::TABLES, 0);
            $skipped = [];
            foreach ($data['plants'] as $plant) {
                [$status, , $family, $source] = $this->inspect($plant, true);
                if ($status !== 'new') {
                    $skipped[] = ['scientific_name'=>$plant['scientific_name'],'reason'=>$status];
                    continue;
                }

                $familyId = $family?->id ?? $this->insert('plant_families', $plant['family'] + ['is_active'=>true], $inserted);
                $speciesId = $this->insert('plant_species', Arr::only($plant, ['scientific_name','slug','name_ar','name_en','plant_type','life_cycle','description_ar','description_en'])
                    + ['plant_family_id'=>$familyId,'is_active'=>true,'publication_status'=>'draft'], $inserted);
                $sourceId = $source?->id ?? $this->insert('scientific_sources', $plant['source'] + ['verification_status'=>'pending'], $inserted);
                $this->cite($sourceId, 'plant_species', $speciesId, $data['version'], $inserted);

                if (!empty($plant['profile'])) {
                    $profileId = $this->insert('plant_growing_profiles', $plant['profile'] + ['plant_species_id'=>$speciesId,'publication_status'=>'draft'], $inserted);
                    $this->cite($sourceId, 'plant_growing_profiles', $profileId, $data['version'], $inserted);
                    if (!empty($plant['irrigation'])) {
                        $irrigationId = $this->insert('plant_irrigation_profiles', $plant['irrigation'] + [
                            'plant_species_id'=>$speciesId,'plant_growing_profile_id'=>$profileId,'publication_status'=>'draft',
                        ], $inserted);
                        $this->cite($sourceId, 'plant_irrigation_profiles', $irrigationId, $data['version'], $inserted);
                    }
                }
            }
            return ['version'=>$data['version'],'inserted'=>$inserted,'skipped'=>$skipped];
        }, 3);
    }

    private function insert(string $table, array $attributes, array &$counts): int
    {
        $id = DB::table($table)->insertGetId($attributes + [
            'public_id'=>(string) Str::ulid(),'created_at'=>now(),'updated_at'=>now(),
        ]);
        $counts[$table]++;
        return $id;
    }

    private function cite(int $source, string $table, int $id, string $version, array &$counts): void
    {
        DB::table('agricultural_citations')->insert([
            'scientific_source_id'=>$source,'citable_type'=>$table,'citable_id'=>$id,
            'notes'=>"Research pack $version. Review the referenced page and local applicability before publication.",
            'created_at'=>now(),'updated_at'=>now(),
        ]);
        $counts['agricultural_citations']++;
    }
}
