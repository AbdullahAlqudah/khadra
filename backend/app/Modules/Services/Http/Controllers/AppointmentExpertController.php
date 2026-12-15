<?php

namespace App\Modules\Services\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Services\Services\AppointmentExpertDirectory;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

final class AppointmentExpertController extends Controller
{
    public function __construct(
        private readonly AppointmentExpertDirectory $directory
    ) {}

    public function index(
        Request $request,
        string $record
    ): JsonResponse {
        $data = $request->validate([
            'consultation_mode' => [
                'required',
                'in:online,field',
            ],
            'search' => [
                'nullable',
                'string',
                'max:100',
            ],
            'page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:10000',
            ],
        ]);

        return response()->json([
            'data' => $this->directory->list(
                $request->user(),
                $record,
                $data['consultation_mode'],
                $data['search'] ?? null,
                (int) ($data['page'] ?? 1)
            ),
        ])->header(
            'Cache-Control',
            'private, no-store'
        );
    }
}