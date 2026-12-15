<?php

namespace App\Modules\Services\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Services\Services\AgriculturalAppointmentManager;
use Illuminate\Http\Request;

class AgriculturalAppointmentController extends Controller
{
    public function __construct(
        private readonly AgriculturalAppointmentManager $appointments
    ) {}

    private function result(mixed $data, int $status = 200)
    {
        return response()
            ->json(['data' => $data], $status)
            ->header('Cache-Control', 'private, no-store');
    }

    public function propose(Request $request, string $record)
    {
        return $this->result(
            $this->appointments->propose(
                $request->user(),
                $record,
                $request->all()
            ),
            201
        );
    }

    public function customerIndex(Request $request, string $record)
    {
        return $this->result(
            $this->appointments->forRequest(
                $request->user(),
                $record
            )
        );
    }

    public function adminIndex(Request $request, string $record)
    {
        return $this->result(
            $this->appointments->forRequest(
                $request->user(),
                $record,
                true
            )
        );
    }

    public function expertIndex(Request $request)
    {
        return $this->result(
            $this->appointments->forExpert($request->user())
        );
    }

    public function respond(Request $request, string $appointment)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:confirmed,declined'],
        ]);

        return $this->result(
            $this->appointments->respond(
                $request->user(),
                $appointment,
                $data['decision']
            )
        );
    }

    public function cancel(Request $request, string $appointment)
    {
        return $this->result(
            $this->appointments->cancel(
                $request->user(),
                $appointment
            )
        );
    }

    public function adminCancel(Request $request, string $appointment)
    {
        return $this->result(
            $this->appointments->cancel(
                $request->user(),
                $appointment,
                true
            )
        );
    }
}