<?php

namespace App\Modules\Recommendations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Recommendations\Services\GrowingAdvisorService;
use Illuminate\Http\Request;

class GrowingAdvisorController extends Controller
{
    public function __construct(
        private GrowingAdvisorService $advisor
    ) {}

    public function recommend(Request $request)
    {
        return response()->json([
            'data' => $this->advisor->recommend($request->all()),
        ]);
    }

    public function save(Request $request)
    {
        return response()->json([
            'data' => $this->advisor->save(
                (int) $request->user()->id,
                $request->all()
            ),
        ], 201);
    }

    public function history(Request $request)
    {
        return response()->json([
            'data' => $this->advisor->history(
                (int) $request->user()->id
            ),
        ]);
    }

    public function show(Request $request, string $session)
    {
        return response()->json([
            'data' => $this->advisor->show(
                (int) $request->user()->id,
                $session
            ),
        ]);
    }
}