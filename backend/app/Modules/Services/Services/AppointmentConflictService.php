<?php

namespace App\Modules\Services\Services;

use App\Models\User;
use App\Modules\Services\Models\AgriculturalServiceAppointment;
use App\Modules\Services\Models\AgriculturalServiceRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class AppointmentConflictService
{
    public function ensureAvailable(
        int $expertUserId,
        AppointmentWindow $window,
        ?int $excludedAppointmentId = null
    ): void {
        $this->ensureParticipantAvailable(
            $expertUserId,
            $window,
            $excludedAppointmentId
        );
    }

    public function ensureParticipantAvailable(
        int $userId,
        AppointmentWindow $window,
        ?int $excludedAppointmentId = null
    ): void {
        if (DB::transactionLevel() < 1) {
            throw new LogicException(
                'Availability must be checked inside a transaction.'
            );
        }

        User::query()
            ->whereKey($userId)
            ->lockForUpdate()
            ->firstOrFail();

        $conflict = AgriculturalServiceAppointment::query()
            ->where(function ($query) use ($userId) {
                $query->where('expert_user_id', $userId)
                    ->orWhereIn(
                        'agricultural_service_request_id',
                        AgriculturalServiceRequest::query()
                            ->select('id')
                            ->where('user_id', $userId)
                    );
            })
            ->where(function ($query) {
                $query->where('status', 'confirmed')
                    ->orWhere(function ($proposal) {
                        $proposal->where('status', 'proposed')
                            ->where(
                                'starts_at',
                                '>',
                                now('UTC')->format('Y-m-d H:i:s')
                            );
                    });
            })
            ->where(
                'starts_at',
                '<',
                $window->endsAt->format('Y-m-d H:i:s')
            )
            ->where(
                'ends_at',
                '>',
                $window->startsAt->format('Y-m-d H:i:s')
            )
            ->when(
                $excludedAppointmentId !== null,
                fn ($query) => $query->where(
                    'id',
                    '!=',
                    $excludedAppointmentId
                )
            )
            ->lockForUpdate()
            ->first(['id']);

        if ($conflict) {
            throw ValidationException::withMessages([
                'starts_at' =>
                    'A participant already has an overlapping appointment.',
            ]);
        }
    }
}