<?php

namespace App\Modules\Services\Services;

use App\Models\User;
use App\Modules\Services\Models\AgriculturalServiceAppointment;
use Illuminate\Support\Facades\DB;

final class AppointmentAuditHistory
{
    public function forAppointment(
        User $administrator,
        string $publicId
    ) {
        abort_unless(
            $administrator->hasRole('super_admin')
                && $administrator->status === 'active'
                && $administrator->hasVerifiedEmail(),
            403
        );

        $appointment = AgriculturalServiceAppointment::query()
            ->where('public_id', $publicId)
            ->firstOrFail();

        return DB::table(
            'agricultural_appointment_events'
        )
            ->where('appointment_id', $appointment->id)
            ->select([
                'id',
                'event_type',
                'previous_status',
                'current_status',
                'occurred_at',
            ])
            ->orderByDesc('id')
            ->paginate(20);
    }
}