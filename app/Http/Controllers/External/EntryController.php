<?php

namespace App\Http\Controllers\External;

use App\Http\Controllers\Controller;
use App\Models\ExternalAccessLink;
use App\Services\External\ExternalSession;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Opening a link always drops any existing external session and asks for a new
 * OTP (BR-69). An unknown, revoked, or expired token gets the neutral screen.
 */
class EntryController extends Controller
{
    public function __invoke(Request $request, string $token, ExternalSession $session): Response
    {
        $link = $this->resolve($token);

        if (! $link instanceof ExternalAccessLink || ! $link->isUsable()) {
            return Inertia::render('portal/invalid');
        }

        $session->clear();

        return Inertia::render('portal/verify', [
            'token' => $token,
        ]);
    }

    private function resolve(string $token): ?ExternalAccessLink
    {
        return ExternalAccessLink::query()
            ->where('token_hash', hash('sha256', $token))
            ->first();
    }
}
