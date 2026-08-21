<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AppointmentArrived extends Notification
{
    use Queueable;

    public function __construct(public Appointment $appointment) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'appointment_arrived',
            'appointment_id' => $this->appointment->id,
            'patient_id' => $this->appointment->patient_id,
            'patient_name' => $this->appointment->patient->name,
            'message' => $this->appointment->patient->name.' has arrived for the '
                .$this->appointment->type.' appointment.',
        ];
    }
}
