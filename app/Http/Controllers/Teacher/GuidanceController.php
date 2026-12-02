<?php

namespace App\Http\Controllers\Teacher;

use App\Actions\Supervision\GiveFeedback;
use App\Enums\ApplicationStatus;
use App\Enums\ApprovalStep;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Supervision\GiveFeedbackRequest;
use App\Http\Resources\Supervision\GuidanceEntryResource;
use App\Http\Resources\Supervision\GuidanceStudentResource;
use App\Models\Application;
use App\Models\GuidanceEntry;
use App\Models\Report;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Teacher Bimbingan (M5.3): the supervised students with replied counters, the
 * thread detail, and feedback. The `aksi-lanjutan` slot on the detail page is
 * filled by task 6.2.
 */
class GuidanceController extends Controller
{
    public function index(Request $request): Response
    {
        $applications = $this->scope($request)->applications()
            ->where('status', ApplicationStatus::SedangPkl->value)
            ->with([
                'student.user',
                'classroom',
                'major',
                'companyPeriod.company',
                'guidanceEntries',
            ])
            ->orderBy('id')
            ->get();

        return Inertia::render('guru/guidance/index', [
            'students' => GuidanceStudentResource::collection($applications)->resolve($request),
        ]);
    }

    public function show(Request $request, int $application): Response
    {
        $model = $this->find($request, $application);

        $entries = $model->guidanceEntries()
            ->with(['studentFile', 'feedbackFile'])
            ->orderBy('id')
            ->get();

        $replied = $entries->whereNotNull('replied_at')->whereNull('archived_at')->count();
        $report = Report::query()->where('application_id', $model->id)->first();
        $supervisor = $model->supervisorAssignments()
            ->where('teacher_user_id', $request->user()->id)
            ->whereNull('ended_at')
            ->first();

        return Inertia::render('guru/guidance/show', [
            'application' => [
                'id' => $model->id,
                'status' => $model->status->value,
                'company' => $model->companyPeriod->company->name,
                'student' => [
                    'name' => $model->student->user->name,
                    'nis' => $model->student->nis,
                ],
                'classroom' => $model->classroom->name,
                'supervisor' => $supervisor?->teacherUser?->name,
            ],
            'entries' => GuidanceEntryResource::collection($entries)->resolve($request),
            'summary' => [
                'replied_count' => $replied,
                'required' => 4,
                'can_mark_final' => $model->status === ApplicationStatus::SedangPkl && $replied >= 4,
                'final_part_marked_at' => $report?->final_part_marked_at?->toIso8601String(),
            ],
            'report' => $report instanceof Report ? [
                'id' => $report->id,
                'status' => $report->status->value,
                'current_step' => $report->current_step?->value,
                'version_no' => (int) $report->versions()->max('version_no'),
                'can_sign_step1' => $report->status === ReportStatus::DalamPengesahan
                    && $report->current_step === ApprovalStep::GuruPembimbing,
            ] : null,
        ]);
    }

    public function storeFeedback(
        GiveFeedbackRequest $request,
        int $entry,
        GiveFeedback $give,
    ): RedirectResponse {
        $model = GuidanceEntry::query()->findOrFail($entry);

        abort_unless(
            $this->scope($request)->applications()->whereKey($model->application_id)->exists(),
            404,
        );

        /** @var UploadedFile|null $file */
        $file = $request->file('file');

        $give->handle(
            $model,
            $request->filled('feedback') ? (string) $request->input('feedback') : null,
            $file,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Umpan balik dikirim.',
        ]);

        return back();
    }

    private function find(Request $request, int $application): Application
    {
        return $this->scope($request)->applications()
            ->with(['student.user', 'classroom', 'companyPeriod.company'])
            ->findOrFail($application);
    }

    private function scope(Request $request): VisibleTo
    {
        /** @var User $user */
        $user = $request->user();

        return new VisibleTo($user, Role::GuruPembimbing);
    }
}
