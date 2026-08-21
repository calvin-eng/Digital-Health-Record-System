<?php

namespace App\Notifications;

use App\Models\Vaccination;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class VaccinationDue extends Notification
{
    use Queueable;

    public function __construct(public Vaccination $vaccination) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type'           => 'vaccination_due',
            'vaccination_id' => $this->vaccination->id,
            'child_name'     => $this->vaccination->child->name,
            'vaccine_name'   => $this->vaccination->vaccine_name,
            'next_due'       => $this->vaccination->next_due->toDateString(),
            'message'        => $this->vaccination->child->name.' anapaswa kupata '
                                .$this->vaccination->vaccine_name.' tarehe '
                                .$this->vaccination->next_due->format('d M Y').'.',
        ];
    }
}
