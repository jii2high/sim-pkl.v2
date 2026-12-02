<?php

namespace App\Http\Controllers\External;

use App\Http\Controllers\Controller;
use App\Models\ExternalAccessLink;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Portal landing after a verified OTP (M6.3). Task 6.4 replaces this with the
 * purpose-specific signer screen; for now it confirms the session and offers to
 * finish.
 */
class HomeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $link = $request->attributes->get('external_link');

        abort_unless($link instanceof ExternalAccessLink, 404);

        return Inertia::render('portal/home', [
            'purpose' => $link->purpose->value,
            'person' => $link->externalPerson?->full_name,
        ]);
    }
}
