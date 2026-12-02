<?php

namespace App\Actions\External;

use App\Services\External\ExternalSession;

/**
 * BR-69, AC-51: the external session ends after the last task; the next request
 * to a guarded page sends the visitor back to the invalid/finished screen.
 */
final class EndExternalSession
{
    public function __construct(private readonly ExternalSession $session) {}

    public function handle(): void
    {
        $this->session->clear();
    }
}
