<?php

namespace App\Modules\Agriculture\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Agriculture\Services\PublicEncyclopediaService;
use Illuminate\Http\Request;

class PublicEncyclopediaController extends Controller
{
    public function __construct(
        private PublicEncyclopediaService $encyclopedia
    ) {}

    public function index(Request $request)
    {
        return response()->json([
            'data' => $this->encyclopedia->index($request->all()),
        ]);
    }

    public function show(string $slug)
    {
        return response()->json([
            'data' => $this->encyclopedia->show($slug),
        ]);
    }
}
