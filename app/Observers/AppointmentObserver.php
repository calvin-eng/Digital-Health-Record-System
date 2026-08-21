<?php

namespace App\Observers;

use App\Models\Appointment;
use App\Notifications\AppointmentArrived;
use App\Services\BadgeEvaluationService;

class AppointmentObserver
{
    public function updated(Appointment $appointment): void
    {
        if (! $appointment->wasChanged('status')) {
            return;
        }

        if ($appointment->status === 'arrived') {
            $appointment->rchUser?->notify(new AppointmentArrived($appointment));

            return;
        }

        if ($appointment->status !== 'completed') {
            return;
        }

        $service = app(BadgeEvaluationService::class);

        foreach ($appointment->patient?->children ?? [] as $child) {
            $service->evaluateForChild($child);
        }
    }
}
