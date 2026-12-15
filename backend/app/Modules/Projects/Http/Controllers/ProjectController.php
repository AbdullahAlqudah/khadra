<?php

namespace App\Modules\Projects\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Projects\Services\ProjectService;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function __construct(private ProjectService $service) {}

    public function index(Request $request)
    {
        return response()->json([
            'data' => $this->service->index($request->all()),
        ]);
    }

    public function store(Request $request)
    {
        return response()->json([
            'data' => $this->service->create(
                $request->user()->id,
                $request->all()
            ),
        ], 201);
    }

    public function show(string $project)
    {
        return response()->json([
            'data' => $this->service->show($project),
        ]);
    }

    public function options(string $project)
    {
        return response()->json([
            'data' => $this->service->options($project),
        ]);
    }

    public function action(Request $request, string $project, string $action)
    {
        return response()->json([
            'data' => $this->service->action(
                $request->user()->id,
                $project,
                $action,
                $request->all()
            ),
        ]);
    }
}