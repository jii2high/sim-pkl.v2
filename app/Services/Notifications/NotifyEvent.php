<?php

namespace App\Services\Notifications;

use App\Models\User;
use App\Notifications\InAppNotification;
use App\Notifications\MailNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;

/**
 * Dispatches one PRD 8 event from its Action. The matrix decides who and on
 * which channels; delivery happens after the Action's transaction commits so
 * a rolled-back change never reaches a user (TRD 9.3, 12.1).
 */
final class NotifyEvent
{
    /**
     * @param  array<string, iterable<int, User>>  $recipients  audience value => users
     * @param  array{title?: string, body?: string, url?: string}  $payload
     */
    public function dispatch(string $event, Model $subject, array $recipients, array $payload = []): void
    {
        $definition = config('notifications.events')[$event] ?? null;

        if (! is_array($definition)) {
            throw new InvalidArgumentException("Event notifikasi [{$event}] tidak dikenal.");
        }

        /** @var array<string, list<string>> $audiences */
        $audiences = $definition['audiences'];

        /** @var array<string, Collection<int, User>> $byChannel */
        $byChannel = ['A' => collect(), 'E' => collect()];

        foreach ($recipients as $audience => $users) {
            $channels = $audiences[$audience]
                ?? throw new InvalidArgumentException("Penerima [{$audience}] tidak termasuk event [{$event}].");

            $audienceUsers = collect($users);

            foreach ($channels as $channel) {
                $byChannel[$channel] = $byChannel[$channel]->merge($audienceUsers);
            }
        }

        $title = $payload['title'] ?? $definition['label'];
        $body = $payload['body'] ?? $title;
        $url = $payload['url'] ?? null;

        DB::afterCommit(function () use ($byChannel, $event, $subject, $title, $body, $url): void {
            $inApp = $byChannel['A']->unique('id')->values();
            $mail = $byChannel['E']->unique('id')->values();

            if ($inApp->isNotEmpty()) {
                Notification::send(
                    $inApp,
                    new InAppNotification($event, $title, $body, $url, $subject),
                );
            }

            if ($mail->isNotEmpty()) {
                Notification::send(
                    $mail,
                    new MailNotification(
                        $event,
                        $title,
                        $body,
                        $url,
                    )->onQueue((string) config('notifications.mail_queue', 'mail')),
                );
            }
        });
    }
}
