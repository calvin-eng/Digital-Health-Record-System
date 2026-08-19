<?php

namespace App\Notifications;

use App\Models\AppointmentRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewAppointmentRequest extends Notification
{
    use Queueable;

    public function __construct(public AppointmentRequest $appointmentRequest) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $symptom = $this->appointmentRequest->symptom === 'other'
            ? $this->appointmentRequest->custom_symptom
            : ucfirst(str_replace('_', ' ', $this->appointmentRequest->symptom));

        return [
            'type' => 'appointment_request',
            'request_id' => $this->appointmentRequest->id,
            'patient_id' => $this->appointmentRequest->patient_id,
            'patient_name' => $this->appointmentRequest->patient->name,
            'symptom' => $this->appointmentRequest->symptom,
            'custom_symptom' => $this->appointmentRequest->custom_symptom,
            'preferred_date' => $this->appointmentRequest->preferred_date->toDateString(),
            'message' => "{$this->appointmentRequest->patient->name} requested a clinic visit"
                ." (symptom: {$symptom}) for ".$this->appointmentRequest->preferred_date->format('d M Y'),
        ];
    }
}
