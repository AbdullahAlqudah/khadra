<?php

namespace App\Modules\Agriculture\Services;

use Illuminate\Support\Facades\DB;

final class AgriculturalExpansionPack
{
    public function __construct(private KnowledgePackService $plants, private PlantHealthPackService $health) {}

    public function plantData(): array
    {
        return json_decode(file_get_contents(database_path('knowledge/mega51-plants.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    public function report(): array
    {
        return ['plants' => $this->plants->report($this->plantData()), 'health' => $this->health->report()];
    }

    public function apply(): array
    {
        return DB::transaction(function () {
            $plants = $this->plants->apply($this->plantData());
            $health = $this->health->apply($this->health->load());
            $totals = $plants['inserted'];
            foreach ($health['inserted'] as $table => $count) {
                $totals[$table] = ($totals[$table] ?? 0) + $count;
            }
            return ['inserted' => $totals, 'plant_skipped' => $plants['skipped'], 'health_skipped' => $health['skipped']];
        });
    }
}
