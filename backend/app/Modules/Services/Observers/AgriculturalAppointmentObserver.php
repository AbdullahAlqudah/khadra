<?php

namespace App\Modules\Services\Observers;

use App\Modules\Services\Models\AgriculturalServiceAppointment;
use App\Modules\Services\Services\AppointmentEventContext;
use App\Modules\Services\Services\AppointmentEventPolicy;
use App\Modules\Services\Services\AppointmentEventRecorder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use LogicException;

final class AgriculturalAppointmentObserver
{
    public function __construct(
        private readonly AppointmentEventPolicy $policy,
        private readonly AppointmentEventRecorder $recorder
    ) {}

    public function creating(
        AgriculturalServiceAppointment $appointment
    ): void {
        $this->requireTransaction();
    }

    public function updating(
        AgriculturalServiceAppointment $appointment
    ): void {
        if ($appointment->isDirty('status')) {
            $this->requireTransaction();
        }
    }

    public function created(
        AgriculturalServiceAppointment $appointment
    ): void {
        $type = $this->policy->transitionType(
            null,
            $appointment->status
        );

        if ($type === null) {
            return;
        }

        $this->recorder->record(
            $appointment,
            $type,
            $this->actorId(),
            null,
            $appointment->status
        );
    }

    public function updated(
        AgriculturalServiceAppointment $appointment
    ): void {
        if (!$appointment->wasChanged('status')) {
            return;
        }

        $previous = $appointment->getOriginal('status');
        $current = $appointment->status;

        $type = $this->policy->transitionType(
            $previous,
            $current
        );

        if ($type === null) {
            return;
        }

        $context = app(
            AppointmentEventContext::class
        )->current();

        if (
            $context === 'appointment_expired'
            && $previous === 'proposed'
            && $current === 'cancelled'
        ) {
            $type = 'appointment_expired';
        }

        $this->recorder->record(
            $appointment,
            $type,
            $type === 'appointment_expired'
                ? null
                : $this->actorId(),
            $previous,
            $current
        );
    }

    private function actorId(): ?int
    {
        $id = Auth::id();

        return $id === null ? null : (int) $id;
    }

    private function requireTransaction(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException(
                'Appointment lifecycle mutations require a transaction.'
            );
        }
    }
}