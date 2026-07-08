<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AppointmentReminder extends Notification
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
            'type'           => 'appointment_reminder',
            'appointment_id' => $this->appointment->id,
            'patient_name'   => $this->appointment->patient->name,
            'scheduled_at'   => $this->appointment->scheduled_at->toDateTimeString(),
            'message'        => "Upcoming appointment for {$this->appointment->patient->name} on "
                                . $this->appointment->scheduled_at->format('d M Y, H:i'),
        ];
    }
}