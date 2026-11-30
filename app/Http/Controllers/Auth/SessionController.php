<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\SessionRevoker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;

/**
 * Session lifetime endpoints (BR-64, BR-63).
 */
class SessionController extends Controller
{
    /**
     * Keep the session alive. The database driver rewrites `last_activity` at
     * the end of this request, so the new expiry is already persisted.
     */
    public function extend(Request $request): JsonResponse|Response
    {
        $request->session()->put('_extended_at', now()->getTimestamp());

        return response()->noContent();
    }

    /**
     * Log out every device, then end the current one too so no session row is
     * recreated on this response (AC-47).
     */
    public function destroyAll(Request $request, SessionRevoker $revoker): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $revoker->all($user);
        }

        $revoker->current($request);

        Inertia::clearHistory();

        return redirect()
            ->route('login')
            ->with('status', 'Semua perangkat telah dikeluarkan.');
    }
}
