<?php

namespace App\Http\Controllers\Shared;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Models\FinalGrade;
use App\Models\Letter;
use App\Models\Student;
use App\Models\User;
use App\Services\Assessment\IndustryAssessmentGroups;
use App\Services\Report\SignatureRows;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * M8.3 / BR-83: one student detail screen for every role. Kaprog and Hubin get
 * the full view plus the assessment-form print button; Walas and Guru read the
 * part their scope covers; a student sees their own record. Out of scope is a
 * uniform 404 through {@see VisibleTo::students()}.
 */
class StudentDetailController extends Controller
{
    public function __invoke(Request $request, Student $student, IndustryAssessmentGroups $industries): Response
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_if($role === null, 403);

        /** @var User $user */
        $user = $request->user();

        $visible = (new VisibleTo($user, $role))->students()->whereKey($student->id)->exists();

        abort_unless($visible, 404);

        $student->load(['user', 'enrollments.classroom.major']);

        $application = $student->applications()
            ->with(['companyPeriod.company', 'major', 'classroom', 'supervisorAssignments.teacherUser'])
            ->latest('id')
            ->first();

        $canPrint = in_array($role, [Role::Kaprog, Role::Hubin], true);

        return Inertia::render('students/show', [
            'detail' => [
                'student' => [
                    'id' => $student->id,
                    'name' => $student->user->name,
                    'nis' => $student->nis,
                    'nisn' => $student->nisn,
                    'classroom' => $application?->classroom->name,
                    'major' => $application?->major->name,
                ],
                'application' => $application instanceof Application ? [
                    'id' => $application->id,
                    'status' => $application->status->value,
                    'company' => $application->companyPeriod->company->name,
                    'start_date' => $application->start_date?->toDateString(),
                    'end_date' => $application->end_date?->toDateString(),
                    'supervisor' => $application->supervisorAssignments
                        ->whereNull('ended_at')
                        ->first()?->teacherUser?->name,
                ] : null,
                'report' => $this->report($application),
                'grade' => $this->grade($application),
                'documents' => $this->documents($student),
                'timeline' => $this->timeline($application),
                'canPrint' => $canPrint,
                'printUrl' => $canPrint && $application instanceof Application
                    ? $this->printUrl($application, $industries)
                    : null,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function report(?Application $application): ?array
    {
        if (! $application instanceof Application) {
            return null;
        }

        $report = $application->report()
            ->with(['approvals.signerUser', 'approvals.signerExternalPerson'])
            ->first();

        if ($report === null) {
            return null;
        }

        return [
            'status' => $report->status->value,
            'current_step' => $report->current_step?->value,
            'steps' => collect(app(SignatureRows::class)->for($report))
                ->map(fn (array $row): array => [
                    'step_no' => $row['step_no'],
                    'status' => $row['status'],
                    'signed_at' => $row['signed_at']?->toIso8601String(),
                    'signer' => $row['name'],
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function grade(?Application $application): ?array
    {
        if (! $application instanceof Application) {
            return null;
        }

        $grade = $application->finalGrades()->where('is_current', true)->first();

        // Grades are only shown after they are released (BR-47).
        if (! $grade instanceof FinalGrade || $grade->released_at === null) {
            return null;
        }

        return [
            'final_score' => number_format((float) $grade->final_score, 2, ',', '.'),
            'is_pass' => $grade->is_pass,
            'released_at' => $grade->released_at->toIso8601String(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function documents(Student $student): array
    {
        return Letter::query()
            ->whereIn('letter_type', ['pengantar', 'keterangan'])
            ->whereHas('items.application', fn ($query) => $query->where('student_id', $student->id))
            ->orderByDesc('issued_at')
            ->get()
            ->map(fn (Letter $letter): array => [
                'id' => $letter->id,
                'type' => $letter->letter_type->value,
                'number' => $letter->letter_number,
                'status' => $letter->status->value,
                'issued_at' => $letter->issued_at->toIso8601String(),
                'download_url' => route('letters.download', ['letter' => $letter->id]),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function timeline(?Application $application): array
    {
        if (! $application instanceof Application) {
            return [];
        }

        return $application->histories()
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(fn (ApplicationHistory $history): array => [
                'action' => $history->action,
                'status_from' => $history->status_from,
                'status_to' => $history->status_to,
                'note' => $history->note,
                'created_at' => $history->created_at->toIso8601String(),
            ])
            ->all();
    }

    private function printUrl(Application $application, IndustryAssessmentGroups $industries): ?string
    {
        $form = $industries->form($application->companyPeriod, $application->major);

        if ($form === null) {
            return null;
        }

        return route('assessment-form.print', [
            'application' => $application->id,
            'form' => $form->id,
        ]);
    }
}
