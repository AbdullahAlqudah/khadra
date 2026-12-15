<?php

namespace App\Modules\Equipment\Services;

use Illuminate\Support\Facades\DB;

final class CustomerRentalService
{
    public function cancel(
        int $userId,
        string $publicId
    ): object {
        return DB::transaction(function () use ($userId, $publicId) {
            $reference = DB::table('equipment_rentals')
                ->where('public_id', $publicId)
                ->where('user_id', $userId)
                ->first();

            abort_unless($reference, 404);

            $equipment = DB::table('agricultural_equipment')
                ->where('id', $reference->equipment_id)
                ->lockForUpdate()->first();

            abort_unless($equipment, 404);

            $rental = DB::table('equipment_rentals')
                ->where('id', $reference->id)
                ->where('user_id', $userId)
                ->lockForUpdate()->first();

            abort_unless($rental, 404);

            if ($rental->status === 'cancelled') {
                return $rental;
            }

            abort_unless(
                $rental->status === 'requested'
                || (
                    $rental->status === 'confirmed'
                    && (int) $rental->total_minor === 0
                ),
                422,
                'This rental cannot be cancelled automatically.'
            );

            DB::table('equipment_rentals')
                ->where('id', $rental->id)
                ->update([
                    'status' => 'cancelled',
                    'updated_at' => now(),
                ]);

            return DB::table('equipment_rentals')->find($rental->id);
        }, 3);
    }
}