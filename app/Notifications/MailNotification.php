<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Middleware\RateLimited;

/**
 * Email side of a PRD 8 event. Queued on the throttled `mail` queue (TRD
 * 12.2, 13.1); the body is a Markdown template so the wording stays in one
 * place across events.
 */
final class MailNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        private readonly string $event,
        private readonly string $title,
        private readonly string $body,
        private readonly ?string $url,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * @return list<object>
     */
    public function middleware(object $notifiable, string $channel): array
    {
        return [new RateLimited('mail')];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->title)
            ->markdown('mail.event', [
                'title' => $this->title,
                'body' => $this->body,
                'event' => $this->event,
            ]);

        if ($this->url !== null) {
            $message->action('Buka SIM PKL', $this->url);
        }

        return $message;
    }
}
