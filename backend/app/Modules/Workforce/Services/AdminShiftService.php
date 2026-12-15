<?php

namespace App\Modules\Workforce\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminShiftService
{
    private function organization(string $publicId): object
    {
        $organization = DB::table('organizations')
            ->where('public_id', $publicId)
            ->whereNull('deleted_at')
            ->first();

        abort_unless($organization, 404);

        return $organization;
    }

    private function shiftQuery(int $organizationId)
    {
        return DB::table('shifts')
            ->where('organization_id', $organizationId);
    }

    public function index(
        string $organizationPublicId,
        array $filters = []
    ): array {
        $organization = $this->organization(
            $organizationPublicId
        );

        $query = $this->shiftQuery($organization->id);

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name_ar', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%");
            });
        }

        if (isset($filters['is_active'])) {
            $query->where(
                'is_active',
                $filters['is_active']
            );
        }

        $result = $query
            ->orderBy('name_en')
            ->paginate(20);

        return [
            'items' => $result->items(),
            'meta' => [
                'current_page' => $result->currentPage(),
                'last_page' => $result->lastPage(),
                'per_page' => $result->perPage(),
                'total' => $result->total(),
            ],
        ];
    }

    public function show(
        string $organizationPublicId,
        int $shiftId
    ): object {
        $organization = $this->organization(
            $organizationPublicId
        );

        $shift = $this->shiftQuery($organization->id)
            ->where('id', $shiftId)
            ->first();

        abort_unless($shift, 404);

        return $shift;
    }

    public function store(
        string $organizationPublicId,
        array $data
    ): object {
        return DB::transaction(function () use (
            $organizationPublicId,
            $data
        ) {
            $organization = $this->organization(
                $organizationPublicId
            );

            $this->validateShift($data);

            $id = DB::table('shifts')->insertGetId([
                'organization_id' => $organization->id,
                'code' => strtoupper(trim($data['code'])),
                'name_ar' => trim($data['name_ar']),
                'name_en' => trim($data['name_en']),
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'timezone' => $data['timezone'],
                'break_minutes' => $data['break_minutes'],
                'grace_period_minutes' =>
                    $data['grace_period_minutes'],
                'crosses_midnight' =>
                    $data['crosses_midnight'],
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $this->show(
                $organizationPublicId,
                $id
            );
        }, 3);
    }

    public function update(
        string $organizationPublicId,
        int $shiftId,
        array $data
    ): object {
        return DB::transaction(function () use (
            $organizationPublicId,
            $shiftId,
            $data
        ) {
            $organization = $this->organization(
                $organizationPublicId
            );

            $shift = $this->shiftQuery($organization->id)
                ->where('id', $shiftId)
                ->lockForUpdate()
                ->first();

            abort_unless($shift, 404);

            $this->validateShift($data);

            DB::table('shifts')
                ->where('id', $shiftId)
                ->update([
                    'code' => strtoupper(trim($data['code'])),
                    'name_ar' => trim($data['name_ar']),
                    'name_en' => trim($data['name_en']),
                    'start_time' => $data['start_time'],
                    'end_time' => $data['end_time'],
                    'timezone' => $data['timezone'],
                    'break_minutes' => $data['break_minutes'],
                    'grace_period_minutes' =>
                        $data['grace_period_minutes'],
                    'crosses_midnight' =>
                        $data['crosses_midnight'],
                    'updated_at' => now(),
                ]);

            return $this->show(
                $organizationPublicId,
                $shiftId
            );
        }, 3);
    }

    public function changeStatus(
        string $organizationPublicId,
        int $shiftId,
        bool $isActive
    ): object {
        return DB::transaction(function () use (
            $organizationPublicId,
            $shiftId,
            $isActive
        ) {
            $organization = $this->organization(
                $organizationPublicId
            );

            $shift = $this->shiftQuery($organization->id)
                ->where('id', $shiftId)
                ->lockForUpdate()
                ->first();

            abort_unless($shift, 404);

            if (!$isActive) {
                $hasFutureSchedules = DB::table(
                    'employee_schedules'
                )
                    ->where('shift_id', $shiftId)
                    ->whereDate('work_date', '>=', today())
                    ->where('status', 'scheduled')
                    ->exists();

                if ($hasFutureSchedules) {
                    throw ValidationException::withMessages([
                        'is_active' =>
                            'This shift has future scheduled employees and cannot be deactivated.',
                    ]);
                }
            }

            DB::table('shifts')
                ->where('id', $shiftId)
                ->update([
                    'is_active' => $isActive,
                    'updated_at' => now(),
                ]);

            return $this->show(
                $organizationPublicId,
                $shiftId
            );
        }, 3);
    }

    private function validateShift(array $data): void
    {
        $start = $data['start_time'];
        $end = $data['end_time'];

        $crossesMidnight = (bool) $data['crosses_midnight'];

        if ($crossesMidnight && $end >= $start) {
            throw ValidationException::withMessages([
                'end_time' =>
                    'End time must be earlier than start time for overnight shifts.',
            ]);
        }

        if (!$crossesMidnight && $end <= $start) {
            throw ValidationException::withMessages([
                'end_time' =>
                    'End time must be later than start time.',
            ]);
        }

        $startAt = today()->setTimeFromTimeString($start);
        $endAt = today()->setTimeFromTimeString($end);

        if ($crossesMidnight) {
            $endAt = $endAt->addDay();
        }

        $duration = $startAt->diffInMinutes($endAt);

        if ((int) $data['break_minutes'] >= $duration) {
            throw ValidationException::withMessages([
                'break_minutes' =>
                    'Break duration must be shorter than shift duration.',
            ]);
        }
    }
}
