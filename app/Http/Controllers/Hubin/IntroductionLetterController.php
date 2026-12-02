<?php

namespace App\Http\Controllers\Hubin;

use App\Actions\Letter\CancelAndReissueLetter;
use App\Actions\Letter\IssueIntroductionLetter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Letter\CancelLetterRequest;
use App\Http\Requests\Letter\IssueIntroductionLetterRequest;
use App\Models\IntroductionGroup;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Issue, issue-as-series, and cancel/reissue (BR-14). The route permission
 * proves the role may issue; the lock in the Action owns the data rules.
 */
class IntroductionLetterController extends Controller
{
    public function store(
        IssueIntroductionLetterRequest $request,
        IssueIntroductionLetter $issue,
    ): RedirectResponse {
        /** @var list<int> $groupIds */
        $groupIds = array_map('intval', (array) $request->validated('group_ids'));
        /** @var User $actor */
        $actor = $request->user();

        $letter = $issue->issue($groupIds[0], $this->number($request), $this->suffix($request), $actor);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Surat pengantar {$letter->letter_number} terbit.",
        ]);

        return back();
    }

    public function storeSeries(
        IssueIntroductionLetterRequest $request,
        IssueIntroductionLetter $issue,
    ): RedirectResponse {
        /** @var list<int> $groupIds */
        $groupIds = array_map('intval', (array) $request->validated('group_ids'));
        /** @var User $actor */
        $actor = $request->user();

        $letters = $issue->issueSeries($groupIds, $this->number($request), $actor);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => count($letters).' surat pengantar terbit sebagai satu rangkaian.',
        ]);

        return back();
    }

    public function cancel(
        CancelLetterRequest $request,
        IntroductionGroup $group,
        CancelAndReissueLetter $cancel,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $letter = $cancel->handle($group, (string) $request->validated('reason'), $actor);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Surat pengganti {$letter->letter_number} terbit.",
        ]);

        return back();
    }

    private function number(IssueIntroductionLetterRequest $request): ?int
    {
        $number = $request->validated('number');

        return is_numeric($number) ? (int) $number : null;
    }

    private function suffix(IssueIntroductionLetterRequest $request): string
    {
        $suffix = $request->validated('suffix');

        return is_string($suffix) ? $suffix : '';
    }
}
