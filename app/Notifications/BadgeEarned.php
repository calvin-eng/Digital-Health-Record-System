<?php

namespace App\Notifications;

use App\Models\Badge;
use App\Models\Child;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BadgeEarned extends Notification
{
    use Queueable;

    public function __construct(
        public Child $child,
        public Badge $badge,
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'badge_earned',
            'badge_id' => $this->badge->id,
            'badge_slug' => $this->badge->slug,
            'badge_name' => $this->badge->name,
            'badge_icon' => $this->badge->icon,
            'child_id' => $this->child->id,
            'child_name' => $this->child->name,
            'message' => "{$this->child->name} earned the '{$this->badge->name}' badge. {$this->badge->description}",
        ];
    }
}
