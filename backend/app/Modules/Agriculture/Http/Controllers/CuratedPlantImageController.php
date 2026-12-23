<?php

namespace App\Modules\Agriculture\Http\Controllers;

use App\Modules\Agriculture\Services\CuratedPlantImageService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

final class CuratedPlantImageController
{
    public function __construct(private CuratedPlantImageService $images) {}

    public function index()
    {
        return ApiResponse::success(['rows' => $this->images->listing()]);
    }

    public function store(Request $request, string $key)
    {
        $request->validate(['confirmed' => ['required', 'accepted']]);
        $result = $this->images->import($key, $request->user()->id);
        return ApiResponse::success($result, status: $result['created'] ? 201 : 200);
    }
}
