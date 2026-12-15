<?php

namespace Tests\Feature;

use App\Modules\Services\Services\AppointmentExpirationService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AppointmentExpirationScheduleTest extends TestCase
{
    public function test_expiration_service_is_resolvable(): void
    {
        $this->assertInstanceOf(
            AppointmentExpirationService::class,
            app(AppointmentExpirationService::class)
        );
    }

    public function test_expiration_command_is_registered(): void
    {
        $this->assertArrayHasKey(
            'khadra:expire-agricultural-appointments',
            Artisan::all()
        );
    }

    public function test_expiration_command_is_scheduled_every_minute(): void
    {
        $events = collect(
            app(Schedule::class)->events()
        )->filter(
            fn ($event) => str_contains(
                $event->command ?? '',
                'khadra:expire-agricultural-appointments'
            )
        );

        $this->assertCount(1, $events);

        $event = $events->first();

        $this->assertSame('* * * * *', $event->expression);

        $this->assertTrue($event->withoutOverlapping);
    }
}