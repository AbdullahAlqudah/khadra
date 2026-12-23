<?php

namespace App\Modules\Equipment\Services;

use Illuminate\Support\Facades\DB;

final class EquipmentAvailabilityService
{
    public function hasMaintenanceConflict(
        int $equipmentId,
        string $startsOn,
        string $endsOn
    ): bool {
        return DB::table('equipment_maintenance')
            ->where('equipment_id', $equipmentId)
            ->where(function ($query) use ($startsOn, $endsOn) {
                $query->where('status', 'in_progress')
                    ->orWhere(function ($scheduled) use (
                        $startsOn,
                        $endsOn
                    ) {
                        $scheduled->where('status', 'scheduled')
                            ->whereDate('scheduled_at', '>=', $startsOn)
                            ->whereDate('scheduled_at', '<=', $endsOn);
                    });
            })
            ->exists();
    }

    public function hasRentalConflict(
        int $equipmentId,
        string $date
    ): bool {
        return DB::table('equipment_rentals')
            ->where('equipment_id', $equipmentId)
            ->where(function ($query) use ($date) {
                $query->where('status', 'active')
                    ->orWhere(function ($confirmed) use ($date) {
                        $confirmed->where('status', 'confirmed')
                            ->where('starts_on', '<=', $date)
                            ->where('ends_on', '>=', $date);
                    });
            })
            ->exists();
    }

    public function assertAvailable(
        int $equipmentId,
        string $startsOn,
        string $endsOn
    ): void {
        abort_if(
            $this->hasMaintenanceConflict(
                $equipmentId,
                $startsOn,
                $endsOn
            ),
            422,
            'Equipment has scheduled or ongoing maintenance.'
        );
    }

    public function hasBookingConflict(int $equipmentId, string $startsOn, string $endsOn, ?int $excludeRental = null): bool
    {
        return DB::table('equipment_rentals')
            ->where('equipment_id', $equipmentId)
            ->when($excludeRental !== null, fn ($query) => $query->where('id', '!=', $excludeRental))
            ->where(function ($query) use ($startsOn, $endsOn) {
                $query->where('status', 'active')
                    ->orWhere(function ($confirmed) use ($startsOn, $endsOn) {
                        $confirmed->where('status', 'confirmed')
                            ->where('starts_on', '<=', $endsOn)
                            ->where('ends_on', '>=', $startsOn);
                    });
            })->exists();
    }

    public function inspect(
        string $publicId,
        string $startsOn,
        string $endsOn
    ): array {
        $equipment = DB::table('agricultural_equipment as e')
            ->join('currencies as c', 'c.id', '=', 'e.currency_id')
            ->where('e.public_id', $publicId)
            ->where('e.is_rentable', true)
            ->where('c.is_active', true)
            ->first([
                'e.id',
                'e.public_id',
                'e.status', 'e.daily_rate_minor',
                'c.code as currency', 'c.decimal_places as currency_decimals',
            ]);

        abort_unless($equipment, 404);

        $rentalConflict = $this->hasBookingConflict((int) $equipment->id, $startsOn, $endsOn);

        $maintenanceConflict = $this->hasMaintenanceConflict(
            (int) $equipment->id,
            $startsOn,
            $endsOn
        );

        $available = $equipment->status === 'available'
            && !$rentalConflict
            && !$maintenanceConflict;

        return [
            'public_id' => $equipment->public_id,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'available' => $available,
            'rental_conflict' => $rentalConflict,
            'maintenance_conflict' => $maintenanceConflict,
            'reservation_guaranteed' => false,
            'quote' => RentalQuote::make(
                $equipment->public_id, $startsOn, $endsOn,
                (int) $equipment->daily_rate_minor, $equipment->currency, (int) $equipment->currency_decimals
            ),
        ];
    }
}