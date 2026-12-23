<?php

namespace App\Modules\Garden\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Garden\Services\GardenService;
use App\Modules\Garden\Services\PlantCareService;
use Illuminate\Http\Request;

class GardenController extends Controller
{
    public function __construct(
        private GardenService $gardens,
        private PlantCareService $care
    ) {}

    private function result($data, int $status = 200)
    {
        return response()->json(['data' => $data], $status);
    }

    public function dashboard(Request $request)
    {
        return $this->result(
            $this->gardens->dashboard($request->user()->id)
        );
    }

    public function index(Request $request)
    {
        return $this->result(
            $this->gardens->gardens($request->user()->id)
        );
    }

    public function store(Request $request)
    {
        return $this->result(
            $this->gardens->createGarden(
                $request->user()->id, $request->all()
            ), 201
        );
    }

    public function show(Request $request, string $garden)
    {
        return $this->result(
            $this->gardens->garden($request->user()->id, $garden)
        );
    }

    public function update(Request $request, string $garden)
    {
        return $this->result(
            $this->gardens->updateGarden(
                $request->user()->id, $garden, $request->all()
            )
        );
    }

    public function archive(Request $request, string $garden)
    {
        return $this->result(
            $this->gardens->archiveGarden(
                $request->user()->id, $garden
            )
        );
    }

    public function plants(Request $request, string $garden)
    {
        return $this->result(
            $this->gardens->plants($request->user()->id, $garden)
        );
    }

    public function storePlant(Request $request, string $garden)
    {
        return $this->result(
            $this->gardens->createPlant(
                $request->user()->id, $garden, $request->all()
            ), 201
        );
    }

    public function showPlant(Request $request, string $plant)
    {
        return $this->result(
            $this->gardens->plant($request->user()->id, $plant)
        );
    }

    public function updatePlant(Request $request, string $plant)
    {
        return $this->result(
            $this->gardens->updatePlant(
                $request->user()->id, $plant, $request->all()
            )
        );
    }

    public function archivePlant(Request $request, string $plant)
    {
        return $this->result(
            $this->gardens->archivePlant(
                $request->user()->id, $plant
            )
        );
    }

    public function adopt(Request $request, string $garden, \App\Modules\Garden\Services\GardenCarePlanService $plans)
    {
        return $this->result($plans->adopt($request->user()->id, $garden, $request->all()));
    }

    public function carePlan(Request $request, string $plant, \App\Modules\Garden\Services\GardenCarePlanService $plans)
    {
        return $this->result($plans->show($request->user()->id, $plant));
    }

    public function createCarePlan(Request $request, string $plant, \App\Modules\Garden\Services\GardenCarePlanService $plans)
    {
        return $this->result($plans->createForPlant($request->user()->id, $plant, $request->all()));
    }

    public function aiHealthOptions(Request $request, string $plant, \App\Modules\Garden\Services\GardenAiHealthService $health)
    {
        return $this->result($health->options($request->user()->id, $plant));
    }

    public function attachAiHealth(Request $request, string $plant, \App\Modules\Garden\Services\GardenAiHealthService $health)
    {
        return $this->result($health->attach($request->user()->id, $plant, $request->all()));
    }

    public function aiHealthLinks(Request $request, string $plant, \App\Modules\Garden\Services\GardenAiHealthService $health)
    {
        return $this->result($health->links($request->user()->id, $plant));
    }

    public function records(
        Request $request, string $plant, string $resource
    ) {
        return $this->result(
            $this->care->index(
                $request->user()->id, $plant, $resource
            )
        );
    }

    public function storeRecord(
        Request $request, string $plant, string $resource
    ) {
        return $this->result(
            $this->care->create(
                $request->user()->id,
                $plant,
                $resource,
                $request->all()
            ), 201
        );
    }

    public function completeTask(
        Request $request, string $plant, string $record
    ) {
        return $this->result(
            $this->care->completeTask(
                $request->user()->id, $plant, $record
            )
        );
    }

    public function cancelTask(
        Request $request, string $plant, string $record
    ) {
        return $this->result(
            $this->care->cancelTask(
                $request->user()->id, $plant, $record
            )
        );
    }

    public function resolveHealth(
        Request $request, string $plant, string $record
    ) {
        return $this->result(
            $this->care->resolveHealth(
                $request->user()->id,
                $plant,
                $record,
                $request->all()
            )
        );
    }
}