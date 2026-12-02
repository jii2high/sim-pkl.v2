<?php

namespace App\Http\Controllers\Hubin;

use App\Actions\External\IssueLink;
use App\Actions\External\RevokeLink;
use App\Enums\ExternalLinkKind;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ExternalAccessLink;
use App\Models\ExternalPerson;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Hubin issues, reissues, and revokes external links with a recorded reason
 * (BR-49, AC-27). Only Hubin reaches this screen; the `IssueLink`/`RevokeLink`
 * actions stay reusable by the M7 screens.
 */
class ExternalLinkController extends Controller
{
    public function issue(Request $request, ExternalPerson $person, IssueLink $issue): RedirectResponse
    {
        $this->assertHubin();

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $issued = $issue->handle(
            ExternalLinkKind::ReportSigning,
            $person,
            $actor,
            reason: (string) $data['reason'],
        );

        Inertia::flash('externalLink', [
            'person' => $person->full_name,
            'url' => url('/e/'.$issued->token),
        ]);
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Tautan diterbitkan. Salin dan kirimkan ke penanda tangan.',
        ]);

        return back();
    }

    public function revoke(Request $request, ExternalAccessLink $link, RevokeLink $revoke): RedirectResponse
    {
        $this->assertHubin();

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $revoke->handle($link, $actor, (string) $data['reason']);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Tautan dicabut.',
        ]);

        return back();
    }

    private function assertHubin(): void
    {
        abort_unless(Role::tryFrom((string) session('active_role')) === Role::Hubin, 403);
    }
}
