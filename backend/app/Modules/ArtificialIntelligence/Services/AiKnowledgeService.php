<?php

namespace App\Modules\ArtificialIntelligence\Services;

use App\Modules\Agriculture\Models\PlantSpecies;

final class AiKnowledgeService
{
    public function retrieve(string $message): array
    {
        $terms = preg_split(
            '/[^\p{L}\p{N}]+/u',
            mb_strtolower($message),
            -1,
            PREG_SPLIT_NO_EMPTY
        ) ?: [];

        $terms = array_values(array_unique(array_filter(
            $terms,
            fn ($term) => mb_strlen($term) >= 3
        )));

        $terms = array_slice($terms, 0, 15);

        if ($terms === []) {
            return [];
        }

        $plants = PlantSpecies::query()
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
            ->where(function ($query) use ($terms) {
                foreach ($terms as $term) {
                    $search = '%'.$term.'%';

                    $query->orWhere('name_ar', 'like', $search)
                        ->orWhere('name_en', 'like', $search)
                        ->orWhere('scientific_name', 'like', $search);
                }
            })
            ->with('citations.source')
            ->orderBy('id')
            ->limit(5)
            ->get();

        return $plants->map(function ($plant) {
            return [
                'slug' => $plant->slug,
                'name_ar' => $plant->name_ar,
                'name_en' => $plant->name_en,
                'scientific_name' => $plant->scientific_name,
                'description_ar' => mb_substr(
                    (string) $plant->description_ar,
                    0,
                    2000
                ),
                'description_en' => mb_substr(
                    (string) $plant->description_en,
                    0,
                    2000
                ),
                'sources' => $plant->citations
                    ->filter(fn ($citation) =>
                        $citation->source?->verification_status === 'verified'
                    )
                    ->take(5)
                    ->map(fn ($citation) => [
                        'title' => $citation->source->title,
                        'url' => $citation->source->url,
                        'doi' => $citation->source->doi,
                    ])
                    ->values()
                    ->all(),
            ];
        })->all();
    }
}