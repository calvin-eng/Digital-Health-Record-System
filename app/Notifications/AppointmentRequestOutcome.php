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
            ? 'Ombi lako la kliniki la ('.$symptom.') tarehe '
              .$this->appointmentRequest->preferred_date->format('d M Y').' limekubaliwa.'
            : 'Ombi lako la kliniki la ('.$symptom.') tarehe '
              .$this->appointmentRequest->preferred_date->format('d M Y').' limekataliwa.';

        if ($this->appointmentRequest->secretary_comment) {
            $message .= ' Maoni ya katibu: '.$this->appointmentRequest->secretary_comment;
        }

        return [
            'type' => 'appointment_request_outcome',
            'request_id' => $this->appointmentRequest->id,
            'approved' => $this->approved,
            'appointment_id' => $this->appointmentRequest->resulting_appointment_id,
            'preferred_date' => $this->appointmentRequest->preferred_date->toDateString(),
            'secretary_comment' => $this->appointmentRequest->secretary_comment,
            'message' => $message,
        ];
    }
}
