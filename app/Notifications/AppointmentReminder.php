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
            'message'        => 'Kumbusho: una '.$this->appointmentTypeLabel().' tarehe '
                                .$this->appointment->scheduled_at->format('d M Y').' saa '
                                .$this->appointment->scheduled_at->format('H:i').'.',
        ];
    }

    private function appointmentTypeLabel(): string
    {
        return match ($this->appointment->type) {
            'antenatal' => 'miadi ya kliniki ya wajawazito',
            'postnatal' => 'miadi ya kliniki baada ya kujifungua',
            'vaccination' => 'miadi ya kliniki ya mtoto',
            'consultation' => 'miadi ya ushauri wa afya',
            default => 'miadi',
        };
    }
}
