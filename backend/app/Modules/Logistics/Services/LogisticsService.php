<?php

namespace App\Modules\Logistics\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class LogisticsService
{
    private const TABLES = [
        'vehicles' => 'fleet_vehicles',
        'drivers' => 'fleet_drivers',
        'deliveries' => 'logistics_deliveries',
    ];

    public function index(string $resource)
    {
        abort_unless(isset(self::TABLES[$resource]), 404);

        return DB::table(self::TABLES[$resource])
            ->orderByDesc('id')->paginate(25);
    }

    public function create(string $resource, array $input, int $actor): object
    {
        abort_unless(isset(self::TABLES[$resource]), 404);

        $rules = match ($resource) {
            'vehicles' => [
                'registration_number' => 'required|string|max:50',
                'vehicle_type' => 'required|string|max:50',
                'capacity_kg' => 'nullable|numeric|min:0|max:1000000',
            ],
            'drivers' => [
                'user_id' => 'required|integer|exists:users,id',
                'license_expires_on' => 'required|date_format:Y-m-d|after_or_equal:today',
            ],
            'deliveries' => [
                'fleet_vehicle_id' => 'required|integer',
                'fleet_driver_id' => 'required|integer',
                'origin' => 'required|string|max:255',
                'destination' => 'required|string|max:255',
                'scheduled_at' => 'required|date|after:now',
            ],
        };

        $data = Validator::make($input, [
            'organization_id' => 'required|integer|exists:organizations,id',
            ...$rules,
        ])->validate();

        return DB::transaction(function () use ($resource, $data, $actor) {
            DB::table('organizations')
                ->where('id', $data['organization_id'])
                ->lockForUpdate()->first();

            if ($resource === 'vehicles') {
                abort_if(
                    DB::table('fleet_vehicles')
                        ->where('organization_id', $data['organization_id'])
                        ->where('registration_number', $data['registration_number'])
                        ->exists(),
                    422,
                    'Duplicate vehicle.'
                );
            }

            if ($resource === 'drivers') {
                abort_if(
                    DB::table('fleet_drivers')
                        ->where('organization_id', $data['organization_id'])
                        ->where('user_id', $data['user_id'])->exists(),
                    422,
                    'Duplicate driver.'
                );
            }

            if ($resource === 'deliveries') {
                $vehicle = DB::table('fleet_vehicles')
                    ->where('organization_id', $data['organization_id'])
                    ->where('id', $data['fleet_vehicle_id'])
                    ->where('status', 'available')
                    ->lockForUpdate()->first();

                $driver = DB::table('fleet_drivers')
                    ->where('organization_id', $data['organization_id'])
                    ->where('id', $data['fleet_driver_id'])
                    ->where('is_active', true)
                    ->whereDate('license_expires_on', '>=', $data['scheduled_at'])
                    ->lockForUpdate()->first();

                abort_unless($vehicle && $driver, 422, 'Invalid vehicle or driver.');

                abort_unless(
                    DB::table('users')
                        ->where('id', $driver->user_id)
                        ->where('status', 'active')
                        ->exists(),
                    422,
                    'Driver account is inactive.'
                );

                $busy = DB::table('logistics_deliveries')
                    ->whereIn('status', ['scheduled', 'in_transit'])
                    ->where(function ($q) use ($vehicle, $driver) {
                        $q->where('fleet_vehicle_id', $vehicle->id)
                            ->orWhere('fleet_driver_id', $driver->id);
                    })->exists();

                abort_if($busy, 422, 'Vehicle or driver already assigned.');

                $data['created_by'] = $actor;
            }

            $table = self::TABLES[$resource];

            $id = DB::table($table)->insertGetId([
                ...$data,
                'public_id' => (string) Str::ulid(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($resource === 'deliveries') {
                DB::table('delivery_events')->insert([
                    'logistics_delivery_id' => $id,
                    'actor_user_id' => $actor,
                    'status' => 'scheduled',
                    'occurred_at' => now(),
                ]);
            }

            return DB::table($table)->find($id);
        }, 3);
    }

    public function transition(string $publicId, int $actor, array $input): object
    {
        $data = Validator::make($input, [
            'status' => 'required|in:in_transit,delivered,cancelled',
            'notes' => 'nullable|string|max:2000',
            'expected_status' => 'nullable|in:scheduled,in_transit,delivered,cancelled',
        ])->validate();

        return DB::transaction(function () use ($publicId, $actor, $data) {
            $delivery = DB::table('logistics_deliveries')
                ->where('public_id', $publicId)
                ->lockForUpdate()->first();

            abort_unless($delivery, 404);

            if ($delivery->status === $data['status']) {
                return $delivery;
            }

            if (isset($data['expected_status'])) {
                abort_unless($delivery->status === $data['expected_status'], 409, 'Delivery status changed. Refresh before saving.');
            }

            $allowed = [
                'scheduled' => ['in_transit', 'cancelled'],
                'in_transit' => ['delivered'],
            ];

            abort_unless(
                in_array($data['status'], $allowed[$delivery->status] ?? [], true),
                422,
                'Invalid delivery transition.'
            );

            if ($data['status'] === 'in_transit') {
                $vehicle = DB::table('fleet_vehicles')
                    ->where('id', $delivery->fleet_vehicle_id)
                    ->where('organization_id', $delivery->organization_id)
                    ->where('status', 'available')
                    ->lockForUpdate()->first();

                $driver = DB::table('fleet_drivers')
                    ->where('id', $delivery->fleet_driver_id)
                    ->where('organization_id', $delivery->organization_id)
                    ->where('is_active', true)
                    ->whereDate('license_expires_on', '>=', today())
                    ->lockForUpdate()->first();

                abort_unless(
                    $vehicle && $driver,
                    422,
                    'Vehicle or driver is not eligible.'
                );

                $activeDriver = DB::table('users')
                    ->where('id', $driver->user_id)
                    ->where('status', 'active')
                    ->exists();

                abort_unless(
                    $activeDriver,
                    422,
                    'Driver account is inactive.'
                );

                $busy = DB::table('logistics_deliveries')
                    ->where('id', '!=', $delivery->id)
                    ->where('status', 'in_transit')
                    ->where(function ($query) use ($delivery) {
                        $query->where(
                            'fleet_vehicle_id',
                            $delivery->fleet_vehicle_id
                        )->orWhere(
                            'fleet_driver_id',
                            $delivery->fleet_driver_id
                        );
                    })
                    ->exists();

                abort_if(
                    $busy,
                    422,
                    'Vehicle or driver has an active delivery.'
                );
            }

            DB::table('logistics_deliveries')
                ->where('id', $delivery->id)->update([
                    'status' => $data['status'],
                    'completed_at' => $data['status'] === 'delivered' ? now() : null,
                    'updated_at' => now(),
                ]);

            DB::table('delivery_events')->insert([
                'logistics_delivery_id' => $delivery->id,
                'actor_user_id' => $actor,
                'status' => $data['status'],
                'notes' => $data['notes'] ?? null,
                'occurred_at' => now(),
            ]);

            return DB::table('logistics_deliveries')->find($delivery->id);
        }, 3);
    }
}