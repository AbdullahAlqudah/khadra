<?php

namespace App\Modules\Agriculture\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Agriculture\Services\AgriculturalKnowledgeService;
use Illuminate\Http\Request;

class AgriculturalKnowledgeController extends Controller
{
    public function __construct(
        private AgriculturalKnowledgeService $knowledge
    ) {}

    public function knowledgePack(\App\Modules\Agriculture\Services\KnowledgePackService $pack)
    {
        return response()->json(['data' => $pack->report()]);
    }

    public function expansionPack(\App\Modules\Agriculture\Services\AgriculturalExpansionPack $pack)
    {
        return response()->json(['data' => $pack->report()]);
    }

    public function index(Request $request, string $resource)
    {
        return response()->json([
            'data' => $this->knowledge->index(
                $resource,
                $request->all()
            ),
        ]);
    }

    public function show(string $resource, string $record)
    {
        return response()->json([
            'data' => $this->knowledge->show($resource, $record),
        ]);
    }

    public function store(Request $request, string $resource)
    {
        return response()->json([
            'data' => $this->knowledge->create(
                $resource,
                $request->all()
            ),
        ], 201);
    }

    public function update(
        Request $request,
        string $resource,
        string $record
    ) {
        return response()->json([
            'data' => $this->knowledge->update(
                $resource,
                $record,
                $request->all()
            ),
        ]);
    }

    public function status(
        Request $request,
        string $resource,
        string $record
    ) {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        return response()->json([
            'data' => $this->knowledge->setActive(
                $resource,
                $record,
                (bool) $data['is_active']
            ),
        ]);
    }

    public function publicSpecies(Request $request)
    {
        return response()->json([
            'data' => $this->knowledge->publicSpecies(
                $request->all()
            ),
        ]);
    }

    public function publicSpeciesDetails(string $slug)
    {
        return response()->json([
            'data' => $this->knowledge->publicSpeciesDetails($slug),
        ]);
    }
}
