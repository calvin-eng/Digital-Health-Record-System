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

        $message = ! $this->approved
            ? 'Ombi lako la kubadilisha miadi limekataliwa.'
            : ($appointment->isCancelled()
                ? 'Ombi lako la kubadilisha miadi limekubaliwa na miadi yako imeghairiwa.'
                : 'Ombi lako la kubadilisha miadi limekubaliwa. Miadi yako mpya ni tarehe '
                  .$appointment->scheduled_at->format('d M Y').' saa '
                  .$appointment->scheduled_at->format('H:i').'.');

        if ($this->changeRequest->secretary_comment) {
            $message .= ' Maoni ya katibu: '.$this->changeRequest->secretary_comment;
        }

        return [
            'type' => 'appointment_change_outcome',
            'appointment_id' => $appointment->id,
            'request_id' => $this->changeRequest->id,
            'approved' => $this->approved,
            'requested_date' => $this->changeRequest->requested_date?->toDateString(),
            'requested_time' => $this->changeRequest->requested_time,
            'secretary_comment' => $this->changeRequest->secretary_comment,
            'message' => $message,
        ];
    }
}
