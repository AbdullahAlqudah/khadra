<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {

        $this->app->scoped(
            \App\Modules\Services\Services\AppointmentEventContext::class
        );

        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

        \App\Modules\Services\Models\AgriculturalServiceAppointment::observe(
            \App\Modules\Services\Observers\AgriculturalAppointmentObserver::class
        );

        //
    }
}
