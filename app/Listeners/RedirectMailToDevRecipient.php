<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSending;
use Symfony\Component\Mime\Address;

/**
 * Sends every development email to MAIL_DEV_RECIPIENT and preserves the real
 * recipients in the subject prefix and the X-Original-To header (TRD 12.2).
 *
 * The rewrite lives here instead of `Mail::alwaysTo()` because that helper
 * replaces the To header before MessageSending fires, which would leave no
 * address to report. The visible behaviour is the same.
 */
final class RedirectMailToDevRecipient
{
    public function handle(MessageSending $event): void
    {
        $redirect = (string) config('mail.dev_recipient');

        if ($redirect === '') {
            return;
        }

        $message = $event->message;

        $original = array_map(
            fn (Address $address): string => $address->getAddress(),
            $message->getTo(),
        );

        if ($original === [] || $original === [$redirect]) {
            return;
        }

        $message->getHeaders()->addTextHeader('X-Original-To', implode(', ', $original));
        $message->subject('[to: '.implode(', ', $original).'] '.($message->getSubject() ?? ''));

        // One mailbox receives everything, exactly like Mail::alwaysTo().
        $message->getHeaders()->remove('To');
        $message->getHeaders()->remove('Cc');
        $message->getHeaders()->remove('Bcc');
        $message->to($redirect);
    }
}
