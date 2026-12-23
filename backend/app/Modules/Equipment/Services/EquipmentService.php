<?php

namespace App\Modules\Equipment\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class EquipmentService
{
    public function index(bool $public = false)
    {
        return DB::table('agricultural_equipment as e')
            ->join('currencies as c', 'c.id', '=', 'e.currency_id')
            ->when($public, fn ($q) => $q
                ->where('e.is_rentable', true)
                ->where('e.status', 'available')
                ->where('c.is_active', true))
            ->orderByDesc('e.id')->paginate(25, [
                'e.*',
                'c.code as currency',
                'c.decimal_places as currency_decimals',
            ]);
    }

    public function create(array $input): object
    {
        $data = Validator::make($input, [
            'organization_id' => 'required|integer|exists:organizations,id',
            'currency_id' => 'required|integer',
            'code' => 'required|alpha_dash|max:50',
            'name_ar' => 'required|string|max:150',
            'name_en' => 'required|string|max:150',
            'equipment_type' => 'required|string|max:50',
            'daily_rate_minor' => 'required|integer|min:0|max:1000000000000',
            'is_rentable' => 'required|boolean',
        ])->validate();

        return DB::transaction(function () use ($data) {
            DB::table('organizations')
                ->where('id', $data['organization_id'])
                ->lockForUpdate()->first();

            abort_unless(
                DB::table('currencies')->where('id', $data['currency_id'])
                    ->where('is_active', true)->exists(),
                422,
                'Invalid currency.'
            );

            abort_if(
                DB::table('agricultural_equipment')
                    ->where('organization_id', $data['organization_id'])
                    ->where('code', $data['code'])->exists(),
                422,
                'Duplicate equipment code.'
            );

            $id = DB::table('agricultural_equipment')->insertGetId([
                ...$data,
                'public_id' => (string) Str::ulid(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return DB::table('agricultural_equipment')->find($id);
        }, 3);
    }

    public function rent(int $user, array $input): object
    {
        $data = Validator::make($input, [
            'equipment' => 'required|ulid',
            'starts_on' => 'required|date_format:Y-m-d',
            'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on',
            'request_key' => 'required|uuid',
            'quote_revision' => ['nullable', 'string', 'regex:/^[a-f0-9]{64}$/D'],
        ])->validate();

        return DB::transaction(function () use ($user, $data) {
            DB::table('users')->where('id', $user)
                ->lockForUpdate()->first();

            $equipment = DB::table('agricultural_equipment')
                ->where('public_id', $data['equipment'])
                ->lockForUpdate()->first();

            abort_unless($equipment, 404);

            $existing = DB::table('equipment_rentals')
                ->where('user_id', $user)
                ->where('request_key', $data['request_key'])->first();

            if ($existing) {
                abort_unless(
                    (int) $existing->equipment_id === (int) $equipment->id &&
                    $existing->starts_on === $data['starts_on'] &&
                    $existing->ends_on === $data['ends_on'],
                    422,
                    'Request key conflict.'
                );

                if (isset($data['quote_revision'])) {
                    $originalQuote = RentalQuote::make($equipment->public_id, $existing->starts_on, $existing->ends_on,
                        (int) $existing->daily_rate_minor, $existing->currency, (int) $existing->currency_decimals);
                    abort_unless(hash_equals($originalQuote['quote_revision'], $data['quote_revision']), 409, 'Request key identifies a different rental quote.');
                }

                return $existing;
            }

            abort_unless($data['starts_on'] >= today()->toDateString(), 422, 'Rental start date is in the past.');
            abort_unless(
                $equipment->is_rentable && $equipment->status === 'available',
                422,
                'Equipment is unavailable.'
            );

            app(EquipmentAvailabilityService::class)->assertAvailable(
                (int) $equipment->id,
                $data['starts_on'],
                $data['ends_on']
            );

            abort_if(app(EquipmentAvailabilityService::class)->hasBookingConflict(
                (int) $equipment->id, $data['starts_on'], $data['ends_on']
            ), 422, 'Equipment has an existing rental conflict.');

            $days = RentalRules::days($data['starts_on'], $data['ends_on']);

            abort_if($days > 365, 422, 'Rental period is too long.');

            $currency = DB::table('currencies')
                ->where('id', $equipment->currency_id)
                ->where('is_active', true)->first();

            abort_unless($currency, 422, 'Inactive currency.');
            $quote = RentalQuote::make($equipment->public_id, $data['starts_on'], $data['ends_on'],
                (int) $equipment->daily_rate_minor, $currency->code, (int) $currency->decimal_places);
            if (isset($data['quote_revision'])) {
                abort_unless(hash_equals($quote['quote_revision'], $data['quote_revision']), 409, 'Rental price changed. Review the current quote.');
            }

            $id = DB::table('equipment_rentals')->insertGetId([
                'public_id' => (string) Str::ulid(),
                'equipment_id' => $equipment->id,
                'user_id' => $user,
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'],
                'rental_days' => $quote['rental_days'],
                'daily_rate_minor' => $quote['daily_rate_minor'],
                'total_minor' => $quote['total_minor'],
                'currency' => $currency->code,
                'currency_decimals' => $currency->decimal_places,
                'request_key' => $data['request_key'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return DB::table('equipment_rentals')->find($id);
        }, 3);
    }

    public function rentals(?int $user = null)
    {
        return DB::table('equipment_rentals as r')
            ->join('agricultural_equipment as e', 'e.id', '=', 'r.equipment_id')
            ->when($user !== null, fn ($q) => $q->where('r.user_id', $user))
            ->orderByDesc('r.id')->paginate(25, ['r.*', 'e.name_ar', 'e.name_en', 'e.public_id as equipment_public_id']);
    }

    public function rentalTransition(string $publicId, string $status, ?string $expectedStatus = null): object
    {
        return DB::transaction(function () use ($publicId, $status, $expectedStatus) {
            $reference = DB::table('equipment_rentals')
                ->where('public_id', $publicId)->first();

            abort_unless($reference, 404);

            $equipment = DB::table('agricultural_equipment')
                ->where('id', $reference->equipment_id)
                ->lockForUpdate()->first();

            $rental = DB::table('equipment_rentals')
                ->where('id', $reference->id)
                ->lockForUpdate()->first();

            if ($rental->status === $status) {
                return $rental;
            }

            if ($expectedStatus !== null) {
                abort_unless($rental->status === $expectedStatus, 409, 'Rental status changed. Refresh before saving.');
            }

            $allowed = [
                'requested' => ['confirmed', 'cancelled'],
                'confirmed' => ['active', 'cancelled'],
                'active' => ['returned'],
            ];

            abort_unless(
                in_array($status, $allowed[$rental->status] ?? [], true),
                422,
                'Invalid rental transition.'
            );

            if ($status === 'confirmed') {
                abort_unless(
                    (int) $rental->total_minor === 0,
                    422,
                    'Paid rentals require a verified payment integration.'
                );

                abort_unless(
                    $equipment->is_rentable &&
                    $equipment->status === 'available' &&
                    $rental->starts_on >= today()->toDateString(),
                    422,
                    'Equipment or rental period is unavailable.'
                );

                app(EquipmentAvailabilityService::class)->assertAvailable(
                    (int) $equipment->id,
                    $rental->starts_on,
                    $rental->ends_on
                );

                $overlap = app(EquipmentAvailabilityService::class)->hasBookingConflict(
                    (int) $equipment->id, $rental->starts_on, $rental->ends_on, (int) $rental->id
                );

                abort_if($overlap, 422, 'Rental period overlaps an existing booking.');
            }

            if ($status === 'active') {
                app(EquipmentAvailabilityService::class)->assertAvailable(
                    (int) $equipment->id,
                    today()->toDateString(),
                    $rental->ends_on
                );

                abort_unless(
                    (int) $rental->total_minor === 0,
                    422,
                    'Verified rental payment is required.'
                );

                abort_unless(
                    $equipment->is_rentable,
                    422,
                    'Equipment is not rentable.'
                );

                abort_unless(
                    $equipment->status === 'available' &&
                    today()->toDateString() >= $rental->starts_on &&
                    today()->toDateString() <= $rental->ends_on,
                    422,
                    'Equipment cannot be handed over.'
                );

                $active = DB::table('equipment_rentals')
                    ->where('equipment_id', $equipment->id)
                    ->where('id', '!=', $rental->id)
                    ->where('status', 'active')->exists();

                abort_if($active, 422, 'Equipment has not been returned.');
            }

            DB::table('equipment_rentals')
                ->where('id', $rental->id)->update([
                    'status' => $status,
                    'returned_at' => $status === 'returned' ? now() : null,
                    'updated_at' => now(),
                ]);

            return DB::table('equipment_rentals')->find($rental->id);
        }, 3);
    }

    public function maintenance()
    {
        return DB::table('equipment_maintenance')
            ->orderByDesc('id')->paginate(25);
    }

    public function scheduleMaintenance(int $actor, array $input): object
    {
        $data = Validator::make($input, [
            'equipment_id' => 'required|integer|exists:agricultural_equipment,id',
            'maintenance_type' => 'required|in:preventive,corrective,inspection',
            'description' => 'required|string|max:2000',
            'scheduled_at' => 'required|date|after:now',
        ])->validate();

        return DB::transaction(function () use ($actor, $data) {
            $equipment = DB::table('agricultural_equipment')
                ->where('id', $data['equipment_id'])
                ->lockForUpdate()->first();

            abort_unless($equipment, 404);

            abort_unless(
                $equipment->status === 'available',
                422,
                'Equipment is unavailable for scheduling.'
            );

            $date = \Carbon\CarbonImmutable::parse(
                $data['scheduled_at']
            )->toDateString();

            abort_if(
                app(EquipmentAvailabilityService::class)
                    ->hasRentalConflict((int) $equipment->id, $date),
                422,
                'Maintenance conflicts with an existing rental.'
            );

            $duplicate = DB::table('equipment_maintenance')
                ->where('equipment_id', $equipment->id)
                ->whereIn('status', ['scheduled', 'in_progress'])
                ->whereDate('scheduled_at', $date)
                ->exists();

            abort_if(
                $duplicate,
                422,
                'Maintenance already exists for this date.'
            );

            $id = DB::table('equipment_maintenance')->insertGetId([
                ...$data,
                'public_id' => (string) Str::ulid(),
                'created_by' => $actor,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return DB::table('equipment_maintenance')->find($id);
        }, 3);
    }

    public function maintenanceTransition(string $publicId, string $status, ?string $expectedStatus = null): object
    {
        return DB::transaction(function () use ($publicId, $status, $expectedStatus) {
            $reference = DB::table('equipment_maintenance')
                ->where('public_id', $publicId)->first();

            abort_unless($reference, 404);

            $equipment = DB::table('agricultural_equipment')
                ->where('id', $reference->equipment_id)
                ->lockForUpdate()->first();

            $record = DB::table('equipment_maintenance')
                ->where('id', $reference->id)
                ->lockForUpdate()->first();

            if ($record->status === $status) {
                return $record;
            }

            if ($expectedStatus !== null) {
                abort_unless($record->status === $expectedStatus, 409, 'Maintenance status changed. Refresh before saving.');
            }

            $allowed = [
                'scheduled' => ['in_progress', 'cancelled'],
                'in_progress' => ['completed'],
            ];

            abort_unless(
                in_array($status, $allowed[$record->status] ?? [], true),
                422,
                'Invalid maintenance transition.'
            );

            if ($status === 'in_progress') {
                abort_unless($equipment->status === 'available', 422);

                $busy = DB::table('equipment_rentals')
                    ->where('equipment_id', $equipment->id)
                    ->whereIn('status', ['confirmed', 'active'])->exists();

                abort_if($busy, 422, 'Equipment has existing reservations.');

                DB::table('agricultural_equipment')
                    ->where('id', $equipment->id)->update([
                        'status' => 'maintenance',
                        'updated_at' => now(),
                    ]);
            }

            if ($status === 'completed') {
                abort_unless(
                    $equipment->status === 'maintenance',
                    422,
                    'Equipment maintenance state is inconsistent.'
                );

                $otherMaintenance = DB::table('equipment_maintenance')
                    ->where('equipment_id', $equipment->id)
                    ->where('id', '!=', $record->id)
                    ->where('status', 'in_progress')
                    ->exists();

                abort_if(
                    $otherMaintenance,
                    422,
                    'Another maintenance operation is in progress.'
                );

                DB::table('agricultural_equipment')
                    ->where('id', $equipment->id)->update([
                        'status' => 'available',
                        'updated_at' => now(),
                    ]);
            }

            DB::table('equipment_maintenance')
                ->where('id', $record->id)->update([
                    'status' => $status,
                    'completed_at' => $status === 'completed' ? now() : null,
                    'updated_at' => now(),
                ]);

            return DB::table('equipment_maintenance')->find($record->id);
        }, 3);
    }
}