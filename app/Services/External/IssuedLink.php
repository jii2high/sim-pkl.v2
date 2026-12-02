<?php

namespace App\Services\External;

use App\Models\ExternalAccessLink;

/**
 * The result of issuing a link: the stored row (hash only) and the raw token,
 * which exists only long enough to email/build the URL (TRD §8.1).
 */
final readonly class IssuedLink
{
    public function __construct(
        public ExternalAccessLink $link,
        public string $token,
    ) {}
}
