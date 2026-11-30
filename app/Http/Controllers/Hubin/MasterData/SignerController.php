<?php

namespace App\Http\Controllers\Hubin\MasterData;

use App\Actions\Company\SaveSigner;
use App\Actions\Company\VerifySigner;
use App\Http\Controllers\Controller;
use App\Http\Requests\Company\SaveSignerRequest;
use App\Models\ExternalPerson;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Master Data tab Signer Industri (BR-07). Hubin verifies the email by hand in
 * M2 (K5); the automatic flow lands in M6.3.
 */
class SignerController extends Controller
{
    public function store(SaveSignerRequest $request, SaveSigner $saveSigner): RedirectResponse
    {
        $data = $request->validated();

        $saveSigner->handle([
            'company_id' => (int) $data['company_id'],
            'full_name' => (string) $data['full_name'],
            'email' => (string) $data['email'],
            'phone' => isset($data['phone']) ? (string) $data['phone'] : null,
            'organization' => isset($data['organization']) ? (string) $data['organization'] : null,
            'contact_role' => (string) $data['contact_role'],
        ]);

        return $this->saved('Signer industri disimpan.');
    }

    public function verify(ExternalPerson $signer, VerifySigner $verifySigner): RedirectResponse
    {
        $verifySigner->handle($signer);

        return $this->saved('Email signer ditandai terverifikasi.');
    }

    private function saved(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
