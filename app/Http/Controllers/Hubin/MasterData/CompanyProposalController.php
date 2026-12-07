<?php

namespace App\Http\Controllers\Hubin\MasterData;

use App\Actions\Company\ApproveCompanyProposal;
use App\Actions\Company\RejectCompanyProposal;
use App\Http\Controllers\Controller;
use App\Models\CompanyProposal;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * BR-102: Hubin reviews student-proposed companies from the Master Data
 * "Usulan" tab.
 */
class CompanyProposalController extends Controller
{
    public function approve(
        Request $request,
        CompanyProposal $proposal,
        ApproveCompanyProposal $approve,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $approve->handle($proposal, $actor);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Usulan disetujui; perusahaan dan periode PKL dibuat.',
        ]);

        return back();
    }

    public function reject(
        Request $request,
        CompanyProposal $proposal,
        RejectCompanyProposal $reject,
    ): RedirectResponse {
        $data = $request->validate([
            'review_note' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $reject->handle($proposal, $actor, (string) $data['review_note']);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Usulan ditolak dengan catatan.',
        ]);

        return back();
    }
}
