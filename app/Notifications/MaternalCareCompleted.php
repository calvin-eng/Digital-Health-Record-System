<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MaternalCareCompleted extends Notification
{
    use Queueable;

    public function __construct(public Appointment $appointment) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $label = $this->appointment->type === 'antenatal'
            ? 'huduma ya kliniki ya wajawazito'
            : 'huduma ya kliniki baada ya kujifungua';

        return [
            'type' => 'maternal_care_completed',
            'appointment_id' => $this->appointment->id,
            'message' => 'Hongera! Umekamilisha '.$label.'. Endelea kutunza afya yako na ya mtoto.',
        ];
    }
}
