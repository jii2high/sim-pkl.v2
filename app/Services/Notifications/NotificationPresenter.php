<?php

namespace App\Services\Notifications;

use Illuminate\Notifications\DatabaseNotification;

/**
 * One shape for the notification panel and the full page.
 */
final class NotificationPresenter
{
    /**
     * @return array{id: string, title: string, body: string, url: string|null, read_at: string|null, created_at: string|null}
     */
    public function present(DatabaseNotification $notification): array
    {
        return [
            'id' => (string) $notification->id,
            'title' => (string) ($notification->data['title'] ?? ''),
            'body' => (string) ($notification->data['body'] ?? ''),
            'url' => $notification->data['url'] ?? null,
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }
}
