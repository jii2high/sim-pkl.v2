<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Letter;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public QR target (BR-19, TRD §11.4, AC-17). Only the number, status, and
 * issue date leave the server. An unknown token gets the same neutral page as
 * an invalid one, with no data at all.
 */
class LetterVerificationController extends Controller
{
    public function __invoke(string $token): Response
    {
        $letter = Letter::query()
            ->where('verification_token_hash', hash('sha256', $token))
            ->first();

        return Inertia::render('public/verification', [
            'result' => $letter instanceof Letter
                ? [
                    'found' => true,
                    'number' => $letter->letter_number,
                    'status' => $letter->status->value,
                    'issued_at' => $letter->issued_at->toIso8601String(),
                ]
                : ['found' => false],
        ]);
    }
}
