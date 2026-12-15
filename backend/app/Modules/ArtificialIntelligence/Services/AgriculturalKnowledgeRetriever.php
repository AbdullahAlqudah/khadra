<?php

namespace App\Modules\ArtificialIntelligence\Services;

use App\Modules\Agriculture\Services\PublicEncyclopediaService;

class AgriculturalKnowledgeRetriever
{
    public function __construct(
        private PublicEncyclopediaService $encyclopedia
    ) {}

    public function retrieve(string $slug): array
    {
        $knowledge = $this->encyclopedia->show($slug);

        return [
            'species' => $knowledge['species'],
            'growing_profiles' => $knowledge['growing_profiles'],
            'seasons' => $knowledge['seasons'],
            'irrigation' => $knowledge['irrigation'],
            'nutrition' => $knowledge['nutrition'],
            'conditions' => $knowledge['conditions'],
            'references' => $knowledge['references'],
        ];
    }
}