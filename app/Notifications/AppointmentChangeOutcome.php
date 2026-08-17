<?php

namespace App\Notifications;

use App\Models\AppointmentChangeRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AppointmentChangeOutcome extends Notification
{
    use Queueable;

    public function __construct(
        public AppointmentChangeRequest $changeRequest,
        public bool $approved,
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $appointment = $this->changeRequest->appointment;

        $message = $this->approved
            ? "Your appointment for {$appointment->patient->name} on "
              .$appointment->scheduled_at->format('d M Y, H:i').' was approved.'
            : 'Your change request for the appointment on '
              .$appointment->scheduled_at->format('d M Y, H:i').' was declined.';

        return [
            'type' => 'appointment_change_outcome',
            'appointment_id' => $appointment->id,
            'request_id' => $this->changeRequest->id,
            'approved' => $this->approved,
            'requested_date' => $this->changeRequest->requested_date?->toDateString(),
            'message' => $message,
        ];
    }
}
