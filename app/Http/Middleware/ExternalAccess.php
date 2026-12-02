<?php

namespace App\Http\Middleware;

use App\Models\ExternalAccessLink;
use App\Services\External\ExternalSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * TRD §8.1, M6.3-1: every external request re-checks the link. A revoked,
 * expired, or unknown link clears the external session and sends the visitor to
 * the neutral invalid screen.
 */
final class ExternalAccess
{
    public function __construct(private readonly ExternalSession $session) {}

    public function handle(Request $request, Closure $next): Response
    {
        $linkId = $this->session->linkId();

        if ($linkId === null || $this->session->expired()) {
            $this->session->clear();

            return redirect()->route('external.invalid');
        }

        $link = ExternalAccessLink::query()
            ->with('externalPerson')
            ->find($linkId);

        if (! $link instanceof ExternalAccessLink || ! $link->isUsable()) {
            $this->session->clear();

            return redirect()->route('external.invalid');
        }

        $request->attributes->set('external_link', $link);

        return $next($request);
    }
}
