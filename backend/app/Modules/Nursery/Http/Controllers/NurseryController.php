<?php

namespace App\Modules\Nursery\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Nursery\Services\NurseryProductionService;
use Illuminate\Http\Request;

class NurseryController extends Controller
{
    public function __construct(
        private NurseryProductionService $nursery
    ) {}

    public function index()
    {
        return response()->json([
            'data' => $this->nursery->index(),
        ]);
    }

    public function store(Request $request)
    {
        return response()->json([
            'data' => $this->nursery->create(
                $request->user()->id,
                $request->all()
            ),
        ], 201);
    }

    public function show(string $batch)
    {
        return response()->json([
            'data' => $this->nursery->details($batch),
        ]);
    }

    public function event(Request $request, string $batch)
    {
        return response()->json([
            'data' => $this->nursery->event(
                $request->user()->id,
                $batch,
                $request->all()
            ),
        ], 201);
    }
}