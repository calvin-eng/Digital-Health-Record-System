<?php

namespace App\Notifications;

use App\Models\Child;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MilestoneDue extends Notification
{
    use Queueable;

    public function __construct(
        public Child $child,
        public string $category,
        public int $milestoneMonth
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $label = $this->category === 'vitamin_a' ? 'Vitamini A' : 'dawa ya minyoo';
        $dueDate = $this->child->dob->copy()->addMonths($this->milestoneMonth);

        return [
            'type' => 'milestone_due',
            'child_id' => $this->child->id,
            'child_name' => $this->child->name,
            'milestone_category' => $this->category,
            'milestone_month' => $this->milestoneMonth,
            'due_date' => $dueDate->toDateString(),
            'message' => $this->child->name.' anapaswa kupata '.$label.' (miezi '
                                    .$this->milestoneMonth.') tarehe '.$dueDate->format('d M Y').'.',
        ];
    }
}
