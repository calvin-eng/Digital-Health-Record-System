<?php

namespace App\Notifications;

use App\Models\AppointmentRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AppointmentRequestOutcome extends Notification
{
    use Queueable;

    public function __construct(
        public AppointmentRequest $appointmentRequest,
        public bool $approved,
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $symptom = $this->appointmentRequest->symptom === 'other'
            ? $this->appointmentRequest->custom_symptom
            : ucfirst(str_replace('_', ' ', $this->appointmentRequest->symptom));

        $message = $this->approved
            ? 'Your clinic visit request for ('.$symptom.') on '
              .$this->appointmentRequest->preferred_date->format('d M Y').' was approved.'
            : 'Your clinic visit request for ('.$symptom.') on '
              .$this->appointmentRequest->preferred_date->format('d M Y').' was declined.';

        return [
            'type' => 'appointment_request_outcome',
            'request_id' => $this->appointmentRequest->id,
            'approved' => $this->approved,
            'appointment_id' => $this->appointmentRequest->resulting_appointment_id,
            'preferred_date' => $this->appointmentRequest->preferred_date->toDateString(),
            'message' => $message,
        ];
    }
}
