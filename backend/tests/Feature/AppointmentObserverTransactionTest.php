<?php

namespace Tests\Feature;

use App\Modules\Services\Models\AgriculturalServiceAppointment;
use App\Modules\Services\Observers\AgriculturalAppointmentObserver;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class AppointmentObserverTransactionTest extends TestCase
{
    public function test_creation_requires_transaction(): void
    {
        $this->assertSame(
            0,
            DB::transactionLevel()
        );

        $appointment = new AgriculturalServiceAppointment();

        $this->expectException(
            LogicException::class
        );

        app(AgriculturalAppointmentObserver::class)
            ->creating($appointment);
    }

    public function test_status_update_requires_transaction(): void
    {
        $this->assertSame(
            0,
            DB::transactionLevel()
        );

        $appointment = new AgriculturalServiceAppointment();

        $appointment->forceFill([
            'status' => 'proposed',
        ]);

        $appointment->syncOriginal();

        $appointment->forceFill([
            'status' => 'confirmed',
        ]);

        $this->expectException(
            LogicException::class
        );

        app(AgriculturalAppointmentObserver::class)
            ->updating($appointment);
    }

    public function test_unchanged_status_does_not_require_transaction(): void
    {
        $appointment = new AgriculturalServiceAppointment();

        $appointment->forceFill([
            'status' => 'proposed',
        ]);

        $appointment->syncOriginal();

        app(AgriculturalAppointmentObserver::class)
            ->updating($appointment);

        $this->assertFalse(
            $appointment->isDirty('status')
        );
    }

    public function test_creation_is_allowed_inside_transaction(): void
    {
        DB::beginTransaction();

        try {
            $appointment = new AgriculturalServiceAppointment();

            app(AgriculturalAppointmentObserver::class)
                ->creating($appointment);

            $this->assertGreaterThan(
                0,
                DB::transactionLevel()
            );
        } finally {
            DB::rollBack();
        }
    }
}