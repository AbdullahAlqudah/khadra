<?php

namespace App\Modules\Logistics\Services;

use Illuminate\Support\Facades\DB;

final class OperationsWorkflowAudit
{
    public function inspect(): array
    {
        $today = today()->toDateString();

        $overlappingRentals = DB::table('equipment_rentals as a')
            ->join('equipment_rentals as b', function ($join) {
                $join->on('a.equipment_id', '=', 'b.equipment_id')
                    ->on('a.id', '<', 'b.id')
                    ->on('a.starts_on', '<=', 'b.ends_on')
                    ->on('a.ends_on', '>=', 'b.starts_on');
            })
            ->whereIn('a.status', ['confirmed', 'active'])
            ->whereIn('b.status', ['confirmed', 'active'])
            ->count();

        $multipleActiveRentals = DB::query()
            ->fromSub(
                DB::table('equipment_rentals')
                    ->select('equipment_id')
                    ->where('status', 'active')
                    ->groupBy('equipment_id')
                    ->havingRaw('COUNT(*) > 1'),
                'duplicate_rentals'
            )->count();

        $maintenanceConflicts = DB::table('equipment_rentals as r')
            ->join(
                'equipment_maintenance as m',
                'm.equipment_id',
                '=',
                'r.equipment_id'
            )
            ->whereIn('r.status', ['confirmed', 'active'])
            ->where(function ($query) {
                $query->where('m.status', 'in_progress')
                    ->orWhere(function ($scheduled) {
                        $scheduled->where('m.status', 'scheduled')
                            ->whereRaw('DATE(m.scheduled_at) >= r.starts_on')
                            ->whereRaw('DATE(m.scheduled_at) <= r.ends_on');
                    });
            })->count();

        $invalidDeliveryAssignments = DB::table('logistics_deliveries as d')
            ->join('fleet_vehicles as v', 'v.id', '=', 'd.fleet_vehicle_id')
            ->join('fleet_drivers as f', 'f.id', '=', 'd.fleet_driver_id')
            ->whereIn('d.status', ['scheduled', 'in_transit'])
            ->where(function ($query) {
                $query->whereColumn(
                    'd.organization_id',
                    '!=',
                    'v.organization_id'
                )->orWhereColumn(
                    'd.organization_id',
                    '!=',
                    'f.organization_id'
                );
            })->count();

        $duplicateVehicleAssignments = $this->duplicates(
            'fleet_vehicle_id'
        );

        $duplicateDriverAssignments = $this->duplicates(
            'fleet_driver_id'
        );

        $violations = [
            'overlapping_rental_pairs' => $overlappingRentals,
            'multiple_active_rentals' => $multipleActiveRentals,
            'maintenance_rental_conflicts' => $maintenanceConflicts,
            'invalid_delivery_assignments' => $invalidDeliveryAssignments,
            'duplicate_vehicle_assignments' => $duplicateVehicleAssignments,
            'duplicate_driver_assignments' => $duplicateDriverAssignments,
        ];

        return [
            'healthy' => array_sum($violations) === 0,
            'violations' => $violations,

            'attention' => [
                'overdue_rentals' => DB::table('equipment_rentals')
                    ->where('status', 'active')
                    ->where('ends_on', '<', $today)
                    ->count(),

                'expired_uncollected_rentals' =>
                    DB::table('equipment_rentals')
                        ->whereIn('status', ['requested', 'confirmed'])
                        ->where('ends_on', '<', $today)
                        ->count(),

                'overdue_maintenance' =>
                    DB::table('equipment_maintenance')
                        ->where('status', 'scheduled')
                        ->where('scheduled_at', '<', now())
                        ->count(),

                'overdue_deliveries' =>
                    DB::table('logistics_deliveries')
                        ->where('status', 'scheduled')
                        ->where('scheduled_at', '<', now())
                        ->count(),

                'expired_driver_licenses' =>
                    DB::table('fleet_drivers')
                        ->where('is_active', true)
                        ->where('license_expires_on', '<', $today)
                        ->count(),
            ],

            'read_only' => true,
            'checked_at' => now()->toISOString(),
        ];
    }

    private function duplicates(string $column): int
    {
        return DB::query()
            ->fromSub(
                DB::table('logistics_deliveries')
                    ->select($column)
                    ->whereIn('status', ['scheduled', 'in_transit'])
                    ->groupBy($column)
                    ->havingRaw('COUNT(*) > 1'),
                'duplicate_assignments'
            )->count();
    }
}