<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Set-password link for an account created or imported without a password
 * (BR-52). The link points at the activation broker, not the 30-minute reset
 * broker, so it stays valid for 24 hours.
 */
class ActivationLink extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $token) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        /** @var User $notifiable */
        $url = URL::to(route('activation.edit', [
            'token' => $this->token,
            'email' => $notifiable->email,
        ], absolute: false));

        return (new MailMessage)
            ->subject('Atur password akun SIM PKL Anda')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Akun SIM PKL Anda sudah dibuat. Atur password lewat tautan di bawah ini.')
            ->action('Atur password', $url)
            ->line('Tautan berlaku 24 jam dan hanya dapat dipakai satu kali.')
            ->line('Jika Anda tidak merasa perlu mengatur password, abaikan email ini.')
            ->salutation('Salam, SIM PKL SMKN 1 Kota Bekasi');
    }
}
