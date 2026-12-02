<?php

namespace App\Services\External;

use App\Models\ExternalAccessLink;
use App\Services\Settings\SettingsRepository;
use Illuminate\Support\Carbon;

/**
 * External portal session (TRD §8.1). The state lives under dedicated `ext_*`
 * session keys, never in the `users` guard; every request re-checks the link in
 * `ExternalAccess`. The session expires after `settings.external_session_hours`.
 */
final class ExternalSession
{
    private const LINK_KEY = 'ext_link_id';

    private const VERIFIED_KEY = 'ext_verified_at';

    public function __construct(private readonly SettingsRepository $settings) {}

    public function start(ExternalAccessLink $link): void
    {
        session([
            self::LINK_KEY => $link->id,
            self::VERIFIED_KEY => now()->toIso8601String(),
        ]);
    }

    public function linkId(): ?int
    {
        $value = session(self::LINK_KEY);

        return is_numeric($value) ? (int) $value : null;
    }

    public function verifiedAt(): ?Carbon
    {
        $value = session(self::VERIFIED_KEY);

        return is_string($value) ? Carbon::parse($value) : null;
    }

    public function expired(): bool
    {
        $at = $this->verifiedAt();

        return $at === null
            || $at->addHours(max(1, $this->settings->int('external_session_hours')))->isPast();
    }

    public function clear(): void
    {
        session()->forget([self::LINK_KEY, self::VERIFIED_KEY]);
    }
}
