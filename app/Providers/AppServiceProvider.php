<?php

namespace App\Providers;

use App\Models\Appointment;
use App\Models\Child;
use App\Models\Vaccination;
use App\Observers\AppointmentObserver;
use App\Observers\ChildObserver;
use App\Observers\VaccinationObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vaccination::observe(VaccinationObserver::class);
        Appointment::observe(AppointmentObserver::class);
        Child::observe(ChildObserver::class);
    }
}
