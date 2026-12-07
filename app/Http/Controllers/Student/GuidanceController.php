<?php

namespace App\Http\Controllers\Student;

use App\Actions\Supervision\MarkFinalPart;
use App\Actions\Supervision\UploadGuidance;
use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Supervision\UploadGuidanceRequest;
use App\Http\Resources\Supervision\GuidanceEntryResource;
use App\Models\Application;
use App\Models\Report;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Student Bimbingan (M5.3): counter, thread, upload, and Bagian Akhir. The
 * application is always resolved through `VisibleTo`, so a student only ever
 * sees their own thread.
 */
class GuidanceController extends Controller
{
    public function index(Request $request): Response
    {
        $scope = $this->scope($request);

        $applications = $scope->applications()
            ->with(['companyPeriod.company', 'major', 'classroom', 'student.user'])
            ->orderByDesc('id')
            ->get();

        $application = $applications->first(
            fn (Application $row): bool => ! in_array($row->status->value, ApplicationStatus::inactiveValues(), true),
        ) ?? $applications->first();

        if (! $application instanceof Application) {
            return Inertia::render('student/guidance/index', [
                'application' => null,
                'entries' => [],
                'summary' => [
                    'replied_count' => 0,
                    'required' => 4,
                    'can_mark_final' => false,
                    'final_part_marked_at' => null,
                ],
            ]);
        }

        $entries = $application->guidanceEntries()
            ->with(['studentFile', 'feedbackFile'])
            ->orderBy('id')
            ->get();

        $replied = $entries->whereNotNull('replied_at')->whereNull('archived_at')->count();
        $report = Report::query()->where('application_id', $application->id)->first();
        $supervisor = $application->supervisorAssignments()
            ->whereNull('ended_at')
            ->with('teacherUser')
            ->first()?->teacherUser;

        return Inertia::render('student/guidance/index', [
            'application' => [
                'id' => $application->id,
                'status' => $application->status->value,
                'company' => $application->companyPeriod->company->name,
                'supervisor' => $supervisor instanceof User ? $supervisor->name : null,
            ],
            'entries' => GuidanceEntryResource::collection($entries)->resolve($request),
            'summary' => [
                'replied_count' => $replied,
                'required' => 4,
                'can_mark_final' => $application->status === ApplicationStatus::SedangPkl && $replied >= 4,
                'final_part_marked_at' => $report?->final_part_marked_at?->toIso8601String(),
            ],
        ]);
    }

    public function store(UploadGuidanceRequest $request, UploadGuidance $upload): RedirectResponse
    {
        $application = $this->currentApplication($request);

        /** @var UploadedFile $file */
        $file = $request->file('file');

        $upload->handle(
            $application,
            $file,
            $request->filled('note') ? (string) $request->input('note') : null,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Bimbingan diunggah.',
        ]);

        return back();
    }

    public function markFinalPart(Request $request, MarkFinalPart $mark): RedirectResponse
    {
        $application = $this->currentApplication($request);

        $mark->handle($application);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Bagian Akhir ditandai. Unggah laporan final di menu Laporan.',
        ]);

        return back();
    }

    private function currentApplication(Request $request): Application
    {
        return $this->scope($request)->applications()
            ->latest('id')
            ->firstOrFail();
    }

    private function scope(Request $request): VisibleTo
    {
        /** @var User $user */
        $user = $request->user();

        return new VisibleTo($user, Role::Siswa);
    }
}
