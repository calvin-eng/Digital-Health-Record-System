<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AppointmentChangeApproved extends Notification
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
            'type' => 'appointment_change_approved',
            'appointment_id' => $this->appointment->id,
            'patient_name' => $this->appointment->patient->name,
            'scheduled_at' => $this->appointment->scheduled_at->toDateTimeString(),
            'rescheduled_from' => $this->appointment->rescheduled_from?->toDateTimeString(),
            'message' => "Appointment for {$this->appointment->patient->name} was rescheduled from "
                                .$this->appointment->rescheduled_from?->format('d M Y, H:i')
                                .' to '.$this->appointment->scheduled_at->format('d M Y, H:i'),
        ];
    }
}
