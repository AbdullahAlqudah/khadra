<?php

namespace App\Modules\Services\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Services\Services\AppointmentAuditHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AppointmentAuditController extends Controller
{
    public function __construct(
        private readonly AppointmentAuditHistory $history
    ) {}

    public function index(
        Request $request,
        string $appointment
    ): JsonResponse {
        $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        return response()->json([
            'data' => $this->history->forAppointment(
                $request->user(),
                $appointment
            ),
        ])->header(
            'Cache-Control',
            'private, no-store'
        );
    }
}