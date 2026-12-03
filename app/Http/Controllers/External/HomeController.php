<?php

namespace App\Http\Controllers\External;

use App\Enums\ExternalLinkKind;
use App\Http\Controllers\Controller;
use App\Models\ExternalAccessLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Portal landing after a verified OTP. Each link purpose routes to its own
 * screen; unknown purposes fall back to the neutral home card.
 */
class HomeController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $link = $request->attributes->get('external_link');

        abort_unless($link instanceof ExternalAccessLink, 404);

        if ($link->purpose === ExternalLinkKind::IndustryAssessment) {
            return redirect()->route('external.industry-assessment');
        }

        if ($link->purpose === ExternalLinkKind::Defense) {
            return redirect()->route('external.examiner');
        }

        return Inertia::render('portal/home', [
            'purpose' => $link->purpose->value,
            'person' => $link->externalPerson?->full_name,
        ]);
    }
}
