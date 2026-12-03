<?php

namespace App\Http\Controllers\External;

use App\Actions\External\RequestOtp;
use App\Actions\External\VerifyOtp;
use App\Enums\ExternalLinkKind;
use App\Http\Controllers\Controller;
use App\Models\ExternalAccessLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * OTP request and verification (TRD §8.2). A wrong code returns the same
 * neutral message as an invalid link, without revealing the target (AC-81).
 */
class OtpController extends Controller
{
    public function request(Request $request, string $token, RequestOtp $requestOtp): Response|RedirectResponse
    {
        $link = $this->resolve($token);

        if (! $link instanceof ExternalAccessLink || ! $link->isUsable()) {
            return Inertia::render('portal/invalid');
        }

        $requestOtp->handle($link);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kode OTP dikirim ke email penanda tangan.',
        ]);

        return back();
    }

    public function verify(Request $request, string $token, VerifyOtp $verify): Response|RedirectResponse
    {
        $link = $this->resolve($token);

        if (! $link instanceof ExternalAccessLink || ! $link->isUsable()) {
            return Inertia::render('portal/invalid');
        }

        $code = trim((string) $request->input('code', ''));

        if (! $verify->handle($link, $code)) {
            return back()->withErrors([
                'code' => 'Kode tidak valid atau tautan tidak dapat digunakan.',
            ]);
        }

        return redirect()->route(match ($link->purpose) {
            ExternalLinkKind::ReportSigning => 'external.signer',
            ExternalLinkKind::Defense => 'external.examiner',
            default => 'external.home',
        });
    }

    private function resolve(string $token): ?ExternalAccessLink
    {
        return ExternalAccessLink::query()
            ->where('token_hash', hash('sha256', $token))
            ->first();
    }
}
