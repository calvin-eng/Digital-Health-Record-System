<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AppointmentCreated extends Notification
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
            'type' => 'appointment_created',
            'appointment_id' => $this->appointment->id,
            'scheduled_at' => $this->appointment->scheduled_at->toDateTimeString(),
            'message' => 'Miadi yako ya '.$this->appointmentTypeLabel().' imepangwa tarehe '
                .$this->appointment->scheduled_at->format('d M Y').' saa '
                .$this->appointment->scheduled_at->format('H:i').'.',
        ];
    }

    private function appointmentTypeLabel(): string
    {
        return match ($this->appointment->type) {
            'antenatal' => 'kliniki ya wajawazito',
            'postnatal' => 'kliniki baada ya kujifungua',
            'vaccination' => 'kliniki ya mtoto',
            'consultation' => 'ushauri wa afya',
            default => $this->appointment->type,
        };
    }
}
