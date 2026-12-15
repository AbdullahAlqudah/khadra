<?php

namespace App\Modules\Services\Services;

use App\Modules\Services\Models\AgriculturalServiceAppointment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

final class AppointmentEventRecorder
{
    public function __construct(
        private readonly AppointmentEventPolicy $policy
    ) {}

    public function record(
        AgriculturalServiceAppointment $appointment,
        string $type,
        ?int $actorId = null,
        ?string $previousStatus = null,
        ?string $currentStatus = null
    ): int {
        if (DB::transactionLevel() < 1) {
            throw new LogicException(
                'Appointment events require a transaction.'
            );
        }

        if (!in_array(
            $type,
            AppointmentEventPolicy::TYPES,
            true
        )) {
            throw new InvalidArgumentException(
                'Unsupported appointment event.'
            );
        }

        $request = $appointment->serviceRequest;

        $timestamp = now('UTC');

        $payload = [
            'appointment_public_id' => $appointment->public_id,
            'request_public_id' => $request->public_id,
            'event_type' => $type,
            'status' => $currentStatus ?? $appointment->status,
        ];

        $encoded = json_encode(
            $payload,
            JSON_THROW_ON_ERROR
        );

        $eventId = DB::table(
            'agricultural_appointment_events'
        )->insertGetId([
            'appointment_id' => $appointment->id,
            'actor_user_id' => $actorId,
            'event_type' => $type,
            'previous_status' => $previousStatus,
            'current_status' => $currentStatus
                ?? $appointment->status,
            'metadata' => $encoded,
            'occurred_at' => $timestamp,
        ]);

        $recipients = $this->policy->recipients(
            (int) $request->user_id,
            (int) $appointment->expert_user_id,
            $actorId
        );

        foreach ($recipients as $recipientId) {
            DB::table(
                'agricultural_appointment_notifications'
            )->insert([
                'event_id' => $eventId,
                'recipient_user_id' => $recipientId,
                'notification_type' => $type,
                'payload' => $encoded,
                'created_at' => $timestamp,
            ]);
        }

        return (int) $eventId;
    }
}