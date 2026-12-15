<?php

namespace App\Modules\Agriculture\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Agriculture\Services\AgriculturalProfileService;
use App\Modules\Agriculture\Services\AgriculturalReviewService;
use Illuminate\Http\Request;

class AgriculturalProfileController extends Controller
{
    public function __construct(
        private AgriculturalProfileService $profiles,
        private AgriculturalReviewService $review
    ) {}

    public function index(Request $request, string $resource)
    {
        return response()->json([
            'data' => $this->profiles->index(
                $resource,
                $request->all()
            ),
        ]);
    }

    public function show(string $resource, string $record)
    {
        return response()->json([
            'data' => $this->profiles->show($resource, $record),
        ]);
    }

    public function store(Request $request, string $resource)
    {
        return response()->json([
            'data' => $this->profiles->create(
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
            'data' => $this->profiles->update(
                $resource,
                $record,
                $request->all()
            ),
        ]);
    }

    public function verifySource(Request $request, string $record)
    {
        $request->validate([
            'confirmed_review' => ['required', 'accepted'],
        ]);

        return response()->json([
            'data' => $this->review->verifySource(
                $record,
                (int) $request->user()->id
            ),
        ]);
    }

    public function cite(
        Request $request,
        string $resource,
        string $record
    ) {
        return response()->json([
            'data' => $this->review->cite(
                $resource,
                $record,
                $request->all()
            ),
        ], 201);
    }

    public function linkCondition(
        Request $request,
        string $record
    ) {
        return response()->json([
            'data' => $this->review->linkCondition(
                $record,
                $request->all()
            ),
        ], 201);
    }

    public function publish(
        Request $request,
        string $resource,
        string $record
    ) {
        $request->validate([
            'confirmed_review' => ['required', 'accepted'],
        ]);

        return response()->json([
            'data' => $this->review->publish(
                $resource,
                $record,
                (int) $request->user()->id
            ),
        ]);
    }

    public function unpublish(
        string $resource,
        string $record
    ) {
        return response()->json([
            'data' => $this->review->unpublish(
                $resource,
                $record
            ),
        ]);
    }
}
