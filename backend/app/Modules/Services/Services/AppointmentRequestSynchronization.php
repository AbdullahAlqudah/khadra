<?php

namespace App\Modules\Services\Services;

use App\Modules\Services\Models\AgriculturalServiceAppointment;
use App\Modules\Services\Models\AgriculturalServiceRequest;
use Illuminate\Support\Facades\DB;
use LogicException;

class AppointmentRequestSynchronization
{
    private function ensureTransaction(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException(
                'Appointment synchronization requires a transaction.'
            );
        }
    }

    public function cancelForRequest(
        AgriculturalServiceRequest $request
    ): int {
        $this->ensureTransaction();

        $appointments = AgriculturalServiceAppointment::query()
            ->where(
                'agricultural_service_request_id',
                $request->id
            )
            ->whereIn(
                'status',
                AppointmentLifecycle::BLOCKING_STATES
            )
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($appointments as $appointment) {
            $appointment->update([
                'status' => 'cancelled',
                'cancelled_at' => now('UTC'),
            ]);
        }

        return $appointments->count();
    }

    public function expireForRequest(
        AgriculturalServiceRequest $request
    ): int {
        $this->ensureTransaction();

        $appointments = AgriculturalServiceAppointment::query()
            ->where(
                'agricultural_service_request_id',
                $request->id
            )
            ->where('status', 'proposed')
            ->where(
                'starts_at',
                '<=',
                now('UTC')->format('Y-m-d H:i:s')
            )
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        return app(
            AppointmentEventContext::class
        )->run(
            'appointment_expired',
            function () use ($appointments): int {
                foreach ($appointments as $appointment) {
                    $appointment->update([
                        'status' => 'cancelled',
                        'cancelled_at' => now('UTC'),
                    ]);
                }

                return $appointments->count();
            }
        );
    }

    public function hasAppointmentHistory(
        AgriculturalServiceRequest $request
    ): bool {
        return AgriculturalServiceAppointment::query()
            ->where(
                'agricultural_service_request_id',
                $request->id
            )
            ->exists();
    }
}