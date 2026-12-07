<?php

namespace App\Http\Controllers\Student;

use App\Actions\Company\SubmitCompanyProposal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Company\SubmitCompanyProposalRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * BR-101: the student proposes a company that is not in the master data yet.
 */
class CompanyProposalController extends Controller
{
    public function store(
        SubmitCompanyProposalRequest $request,
        SubmitCompanyProposal $submit,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $submit->handle($actor, $this->payload($request));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Usulan perusahaan dikirim ke Hubin untuk diverifikasi.',
        ]);

        return back();
    }

    /**
     * @return array{
     *     name: string, address: string|null, phone: string|null,
     *     email: string|null, contact_name: string|null,
     *     contact_phone: string|null
     * }
     */
    private function payload(SubmitCompanyProposalRequest $request): array
    {
        $data = $request->validated();

        return [
            'name' => (string) $data['name'],
            'address' => $this->nullable($data['address'] ?? null),
            'phone' => $this->nullable($data['phone'] ?? null),
            'email' => $this->nullable($data['email'] ?? null),
            'contact_name' => $this->nullable($data['contact_name'] ?? null),
            'contact_phone' => $this->nullable($data['contact_phone'] ?? null),
        ];
    }

    private function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
