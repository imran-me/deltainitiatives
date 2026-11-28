<?php

namespace Modules\Workspace\Notifications;

use Illuminate\Notifications\Notification;

/** In-app (database) notification for the bell. Push is dispatched separately by Notifier. */
class WorkspaceNotification extends Notification
{
    public function __construct(
        public string $kind,
        public string $title,
        public string $body,
        public string $url,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return ['kind' => $this->kind, 'title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }
}
