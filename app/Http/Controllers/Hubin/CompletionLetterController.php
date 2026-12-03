<?php

namespace App\Http\Controllers\Hubin;

use App\Actions\Letter\CancelAndReissueCompletionLetter;
use App\Actions\Letter\IssueCompletionLetter;
use App\Enums\LetterType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Letter\ReissueCompletionLetterRequest;
use App\Models\Application;
use App\Models\Letter;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Hubin issues and replaces Surat Keterangan PKL (M8.1, BR-78). The route
 * permission (`letter.issue` / `letter.revoke_reissue`) already limits both to
 * Hubin; the lock and the released-grade checks live in the Action.
 */
class CompletionLetterController extends Controller
{
    public function store(
        Request $request,
        Application $application,
        IssueCompletionLetter $issue,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $letter = $issue->issue($application->id, $actor);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Surat keterangan {$letter->letter_number} terbit.",
        ]);

        return back();
    }

    public function reissue(
        ReissueCompletionLetterRequest $request,
        Letter $letter,
        CancelAndReissueCompletionLetter $reissue,
    ): RedirectResponse {
        abort_unless($letter->letter_type === LetterType::Keterangan, 404);

        $application = $letter->items()->first()?->application;

        abort_if(! $application instanceof Application, 404);

        /** @var User $actor */
        $actor = $request->user();

        $new = $reissue->handle($application, $letter, (string) $request->validated('reason'), $actor);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Surat keterangan {$new->letter_number} terbit menggantikan surat lama.",
        ]);

        return back();
    }
}
