<?php

namespace App\Http\Controllers\Kaprog;

use App\Actions\Assessment\FinalizeGrade;
use App\Actions\Assessment\ReleaseGrades;
use App\Actions\Defense\UnlockDefenseScore;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\AssessmentSubmission;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * BR-37, BR-38, BR-47: the Kaprog's nilai actions. The list itself lives in the
 * Sidang Nilai tab; these methods finalise, release (single or bulk), and
 * unlock a defense score with a reason. Every action narrows to the majors.
 */
class GradeController extends Controller
{
    public function finalize(
        Request $request,
        Application $application,
        FinalizeGrade $finalize,
    ): RedirectResponse {
        $actor = $this->actor();
        $this->assertMajor($actor, $application->major_id);

        $finalize->handle($application, $actor);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Nilai akhir difinalkan.']);

        return back();
    }

    public function release(Request $request, ReleaseGrades $release): RedirectResponse
    {
        $actor = $this->actor();

        $data = $request->validate([
            'application_id' => ['nullable', 'integer', 'exists:applications,id'],
            'major_id' => ['nullable', 'integer', 'exists:majors,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
        ]);

        if (isset($data['application_id'])) {
            $application = Application::query()->findOrFail((int) $data['application_id']);
            $this->assertMajor($actor, $application->major_id);

            $release->forApplication($application, $actor);

            Inertia::flash('toast', ['type' => 'success', 'message' => 'Nilai siswa dirilis.']);

            return back();
        }

        if (! isset($data['major_id'], $data['academic_year_id'])) {
            throw ValidationException::withMessages([
                'application_id' => 'Pilih siswa, atau jurusan dan periode untuk rilis massal.',
            ]);
        }

        $this->assertMajor($actor, (int) $data['major_id']);

        $summary = $release->forScope((int) $data['major_id'], (int) $data['academic_year_id'], $actor);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $summary['released'].' nilai dirilis, '.$summary['skipped'].' dilewati.',
        ]);

        return back();
    }

    public function unlock(
        Request $request,
        AssessmentSubmission $submission,
        UnlockDefenseScore $unlock,
    ): RedirectResponse {
        $actor = $this->actor();

        $submission->loadMissing('application');
        $this->assertMajor($actor, $submission->application->major_id);

        $data = $request->validate([
            'unlock_reason' => ['required', 'string', 'min:10'],
        ]);

        $unlock->handle($submission, $actor, (string) $data['unlock_reason']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kunci nilai dibuka dan tautan penguji diterbitkan ulang.']);

        return back();
    }

    private function actor(): User
    {
        /** @var User $user */
        $user = request()->user();

        return $user;
    }

    private function assertMajor(User $actor, int $majorId): void
    {
        abort_unless(
            in_array($majorId, (new VisibleTo($actor, Role::Kaprog))->majorIds(), true),
            404,
        );
    }
}
