<?php

namespace App\Http\Controllers\Kaprog;

use App\Actions\Supervision\IssueVisitationLetter;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Supervision\IssueVisitationRequest;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Kaprog issues a visitation letter for a teacher already supervising at the
 * chosen company (BR-48, AC-43). Scope and the supervision guard live in the
 * Action; the controller only proves the period and teacher are in scope.
 */
class VisitationController extends Controller
{
    public function store(IssueVisitationRequest $request, IssueVisitationLetter $issue): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $scope = new VisibleTo($user, Role::Kaprog);
        $majorIds = $scope->majorIds();
        $companyPeriodId = $request->integer('company_period_id');
        $teacherId = $request->integer('teacher_user_id');

        abort_unless(
            $scope->applications()->where('company_period_id', $companyPeriodId)->exists(),
            404,
        );

        $teacherInScope = User::query()
            ->whereKey($teacherId)
            ->role(Role::GuruPembimbing->value)
            ->whereHas('staffAssignments', fn ($query) => $query
                ->whereIn('major_id', $majorIds)
                ->where('assignment_role', 'guru')
                ->whereNull('ended_at'))
            ->exists();

        abort_unless($teacherInScope, 422, 'Guru pembimbing tidak berada pada jurusanmu.');

        $letter = $issue->handle($companyPeriodId, $teacherId, (string) $request->input('start_date'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Surat tugas visitasi {$letter->letter_number} terbit.",
        ]);

        return back();
    }
}
