<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * One entry on the Notifications page. Not queued, so it is saved inside the same database
 * transaction as the change it describes.
 */
class ActivityNotification extends Notification
{
    public function __construct(
        private string $title,
        private string $body,
        private string $url,
        private string $icon = 'bell',
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url, 'icon' => $this->icon];
    }
}
