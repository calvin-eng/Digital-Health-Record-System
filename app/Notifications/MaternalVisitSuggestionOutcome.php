<?php

namespace App\Notifications;

use App\Models\MaternalVisitSuggestion;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MaternalVisitSuggestionOutcome extends Notification
{
    use Queueable;

    public function __construct(
        public MaternalVisitSuggestion $suggestion,
        public bool $approved,
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $message = $this->approved
            ? 'Your suggested '.$this->suggestion->visit_type.' visit for '
                .$this->suggestion->patient->name.' on '
                .$this->suggestion->suggested_date->format('d M Y').' was approved.'
            : 'Your suggested '.$this->suggestion->visit_type.' visit for '
                .$this->suggestion->patient->name.' on '
                .$this->suggestion->suggested_date->format('d M Y').' was declined.';

        return [
            'type' => 'maternal_visit_suggestion_outcome',
            'suggestion_id' => $this->suggestion->id,
            'approved' => $this->approved,
            'appointment_id' => $this->suggestion->resulting_appointment_id,
            'suggested_date' => $this->suggestion->suggested_date->toDateString(),
            'message' => $message,
        ];
    }
}
