<?php

namespace App\Notifications;

use App\Models\MaternalVisitSuggestion;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MaternalVisitSuggested extends Notification
{
    use Queueable;

    public function __construct(public MaternalVisitSuggestion $suggestion) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'maternal_visit_suggestion',
            'suggestion_id' => $this->suggestion->id,
            'patient_id' => $this->suggestion->patient_id,
            'patient_name' => $this->suggestion->patient->name,
            'visit_type' => $this->suggestion->visit_type,
            'suggested_date' => $this->suggestion->suggested_date->toDateString(),
            'message' => $this->suggestion->patient->name.' next '
                .$this->suggestion->visit_type.' visit suggested for '
                .$this->suggestion->suggested_date->format('d M Y'),
        ];
    }
}
