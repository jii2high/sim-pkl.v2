<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\SessionRevoker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Logout on this device. The next Inertia page clears the encrypted history so
 * the back button cannot reveal account data (BR-63, AC-48).
 */
class LogoutController extends Controller
{
    public function __invoke(Request $request, SessionRevoker $revoker): RedirectResponse
    {
        $revoker->current($request);

        Inertia::clearHistory();

        return redirect()->route('home');
    }
}
