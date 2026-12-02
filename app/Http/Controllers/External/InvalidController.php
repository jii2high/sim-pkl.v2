<?php

namespace App\Http\Controllers\External;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Neutral screen for an unknown, revoked, expired, or failed-OTP link (AC-81).
 */
class InvalidController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('portal/invalid');
    }
}
