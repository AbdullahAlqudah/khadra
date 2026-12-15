<?php

namespace App\Modules\Services\Services;

use App\Modules\Services\Models\AgriculturalServiceAppointment;
use Illuminate\Support\Facades\DB;
use LogicException;

final class AppointmentConsentService
{
    public function __construct(
        private readonly AppointmentConsentPolicy $policy
    ) {}

    public function decisions(
        AgriculturalServiceAppointment $appointment
    ): array {
        $responses = DB::table(
            'agricultural_appointment_responses'
        )
            ->where('appointment_id', $appointment->id)
            ->pluck('decision', 'actor_role');

        return [
            'customer' => $responses->get('customer'),
            'expert' => $responses->get('expert'),
        ];
    }

    public function record(
        AgriculturalServiceAppointment $appointment,
        int $actorId,
        string $role,
        string $decision
    ): string {
        if (DB::transactionLevel() < 1) {
            throw new LogicException(
                'Appointment consent requires a transaction.'
            );
        }

        $request = $appointment->serviceRequest;

        abort_unless(
            $this->policy->actorRole(
                $actorId,
                (int) $request->user_id,
                (int) $appointment->expert_user_id
            ) === $role,
            403
        );

        abort_unless(
            in_array(
                $decision,
                ['confirmed', 'declined'],
                true
            ),
            422
        );

        $existing = DB::table(
            'agricultural_appointment_responses'
        )
            ->where('appointment_id', $appointment->id)
            ->where('actor_role', $role)
            ->lockForUpdate()
            ->first();

        if ($existing) {
            abort_unless(
                $existing->decision === $decision,
                409,
                'Appointment response is already recorded.'
            );
        } else {
            DB::table(
                'agricultural_appointment_responses'
            )->insert([
                'appointment_id' => $appointment->id,
                'actor_user_id' => $actorId,
                'actor_role' => $role,
                'decision' => $decision,
                'responded_at' => now('UTC'),
            ]);

            $eventType = app(
                AppointmentEventPolicy::class
            )->responseType($role, $decision);

            app(
                AppointmentEventRecorder::class
            )->record(
                $appointment,
                $eventType,
                $actorId,
                $appointment->status,
                $appointment->status
            );
        }

        $decisions = $this->decisions($appointment);

        return $this->policy->resultingStatus(
            $decisions['customer'],
            $decisions['expert']
        );
    }
}