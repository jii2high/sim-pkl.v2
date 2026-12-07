<?php

namespace App\Http\Controllers\Kaprog;

use App\Enums\DefenseStatus;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\AssessmentSubmission;
use App\Models\DefenseSchedule;
use App\Models\ExternalPerson;
use App\Models\FinalGrade;
use App\Models\GradingScheme;
use App\Models\User;
use App\Services\Defense\DefenseConflictFinder;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kaprog Sidang (DESIGN -> Kaprog, Sidang): the Pool Siap Sidang checklist and
 * the schedule list grouped per date, with a clash marker (BR-34, BR-77).
 */
class DefenseController extends Controller
{
    public function index(Request $request, DefenseConflictFinder $conflicts): Response
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_unless($role === Role::Kaprog, 403);

        /** @var User $user */
        $user = $request->user();
        $majorIds = (new VisibleTo($user, $role))->majorIds();

        $tab = $request->string('tab', 'siswa')->toString();
        $schedules = $this->schedules($majorIds, $conflicts);

        return Inertia::render('kaprog/defense/index', [
            'tab' => in_array($tab, ['siswa', 'jadwal'], true) ? $tab : 'siswa',
            'pool' => $this->pool($majorIds),
            'schedules' => $schedules,
            'sessions' => $this->sessions($schedules),
            'examiners' => ExternalPerson::query()
                ->where('is_active', true)
                ->whereDoesntHave('companyContacts')
                ->orderBy('full_name')
                ->get(['id', 'full_name', 'organization']),
            'nilai' => $this->nilai($majorIds),
        ]);
    }

    /**
     * @param  list<int>  $majorIds
     * @return list<array<string, mixed>>
     */
    private function pool(array $majorIds): array
    {
        $applications = Application::query()
            ->whereIn('major_id', $majorIds)
            ->whereHas('report', fn ($query) => $query->where('status', ReportStatus::Legit->value))
            ->whereDoesntHave('defenseSchedules', fn ($query) => $query->where('status', DefenseStatus::Scheduled->value))
            ->with(['student.user', 'classroom'])
            ->orderBy('id')
            ->get();

        $rows = [];

        foreach ($applications as $application) {
            $scheme = GradingScheme::query()
                ->where('major_id', $application->major_id)
                ->where('academic_year_id', $application->academic_year_id)
                ->where('status', 'published')
                ->exists();
            $industry = AssessmentSubmission::query()
                ->where('application_id', $application->id)
                ->where('assessor_type', 'industry')
                ->exists();

            $rows[] = [
                'application_id' => $application->id,
                'student' => $application->student->user->name,
                'classroom' => $application->classroom?->name,
                'report_legit' => true,
                'scheme_published' => $scheme,
                'examiner_assigned' => false,
                'industry_assessed' => $industry,
                'can_schedule' => $scheme,
            ];
        }

        return $rows;
    }

    /**
     * @param  list<int>  $majorIds
     * @return list<array<string, mixed>>
     */
    private function schedules(array $majorIds, DefenseConflictFinder $conflicts): array
    {
        $schedules = DefenseSchedule::query()
            ->whereHas('application', fn ($query) => $query->whereIn('major_id', $majorIds))
            ->with(['application.student.user', 'application.classroom', 'examinerExternalPerson'])
            ->orderBy('scheduled_date')
            ->orderBy('starts_at')
            ->orderBy('session_order')
            ->orderBy('id')
            ->get();

        return array_values(
            $schedules->map(function (DefenseSchedule $schedule) use ($conflicts): array {
                $hasConflict = $schedule->status === DefenseStatus::Scheduled && $conflicts->find(
                    $schedule->scheduled_date->toDateString(),
                    $schedule->starts_at,
                    $schedule->ends_at,
                    $schedule->examiner_external_person_id,
                    $schedule->room,
                    $schedule->id,
                )->isNotEmpty();

                return [
                    'id' => $schedule->id,
                    'application_id' => $schedule->application_id,
                    'student' => $schedule->application->student->user->name,
                    'classroom' => $schedule->application->classroom?->name,
                    'examiner' => $schedule->examinerExternalPerson->full_name,
                    'examiner_external_person_id' => $schedule->examiner_external_person_id,
                    'scheduled_date' => $schedule->scheduled_date->toDateString(),
                    'starts_at' => substr($schedule->starts_at, 0, 5),
                    'ends_at' => substr($schedule->ends_at, 0, 5),
                    'room' => $schedule->room,
                    'status' => $schedule->status->value,
                    'attempt_no' => $schedule->attempt_no,
                    'session_order' => (int) $schedule->session_order,
                    'has_conflict' => $hasConflict,
                ];
            })->values()->all(),
        );
    }

    /**
     * Group the per-student schedules into sessions (one date + time + room +
     * examiner block). Students inside a session can be reordered later.
     *
     * @param  list<array<string, mixed>>  $schedules
     * @return list<array<string, mixed>>
     */
    private function sessions(array $schedules): array
    {
        /** @var array<string, array<string, mixed>> $groups */
        $groups = [];

        foreach ($schedules as $row) {
            $key = (string) $row['scheduled_date']
                .'|'.(string) $row['starts_at']
                .'|'.(string) $row['ends_at']
                .'|'.(string) $row['room']
                .'|'.(string) $row['examiner_external_person_id'];

            $groups[$key] ??= [
                'id' => (int) $row['id'],
                'date' => (string) $row['scheduled_date'],
                'starts_at' => (string) $row['starts_at'],
                'ends_at' => (string) $row['ends_at'],
                'room' => (string) $row['room'],
                'examiner' => (string) $row['examiner'],
                'student_count' => 0,
                'has_conflict' => false,
            ];

            $groups[$key]['student_count'] = (int) $groups[$key]['student_count'] + 1;
            $groups[$key]['has_conflict'] = (bool) $groups[$key]['has_conflict'] || (bool) $row['has_conflict'];
        }

        usort($groups, fn (array $a, array $b): int => [(string) $a['date'], (string) $a['starts_at']]
            <=> [(string) $b['date'], (string) $b['starts_at']]);

        /** @var array<string, int> $dayNumbers */
        $dayNumbers = [];
        /** @var array<string, int> $sessionNumbers */
        $sessionNumbers = [];

        foreach ($groups as $index => $group) {
            $date = (string) $group['date'];

            $dayNumbers[$date] ??= count($dayNumbers) + 1;
            $sessionNumbers[$date] = ($sessionNumbers[$date] ?? 0) + 1;

            $groups[$index]['day_no'] = $dayNumbers[$date];
            $groups[$index]['session_no'] = $sessionNumbers[$date];
        }

        return $groups;
    }

    /**
     * @param  list<int>  $majorIds
     * @return list<array<string, mixed>>
     */
    private function nilai(array $majorIds): array
    {
        $applications = Application::query()
            ->whereIn('major_id', $majorIds)
            ->whereHas('report', fn ($query) => $query->where('status', ReportStatus::Legit->value))
            ->with(['student.user', 'classroom', 'academicYear', 'major'])
            ->orderBy('id')
            ->get();

        $rows = [];

        foreach ($applications as $application) {
            $scheme = GradingScheme::query()
                ->where('major_id', $application->major_id)
                ->where('academic_year_id', $application->academic_year_id)
                ->where('status', 'published')
                ->with('components.form')
                ->first();

            $components = [];
            $missing = [];

            if ($scheme !== null) {
                foreach ($scheme->components as $component) {
                    $present = AssessmentSubmission::query()
                        ->where('application_id', $application->id)
                        ->where('assessor_type', $component->form->assessor_type->value)
                        ->exists();

                    $components[] = [
                        'label' => $component->label,
                        'assessor_type' => $component->form->assessor_type->value,
                        'form_id' => $component->form_id,
                        'form_title' => $component->form->title,
                        'present' => $present,
                    ];

                    if (! $present) {
                        $missing[] = $component->label;
                    }
                }
            }

            $grade = FinalGrade::query()
                ->where('application_id', $application->id)
                ->where('is_current', true)
                ->first();

            $unlockable = AssessmentSubmission::query()
                ->where('application_id', $application->id)
                ->where('assessor_type', 'defense')
                ->whereNotNull('locked_at')
                ->with('defenseSchedule.examinerExternalPerson')
                ->get()
                ->map(fn (AssessmentSubmission $submission): array => [
                    'submission_id' => $submission->id,
                    'examiner' => $submission->defenseSchedule?->examinerExternalPerson?->full_name,
                    'attempt_no' => $submission->defenseSchedule?->attempt_no,
                ])
                ->values()
                ->all();

            $rows[] = [
                'application_id' => $application->id,
                'student' => $application->student->user->name,
                'classroom' => $application->classroom?->name,
                'major_id' => $application->major_id,
                'major_name' => $application->major->name,
                'academic_year_id' => $application->academic_year_id,
                'academic_year_name' => $application->academicYear->name,
                'components' => $components,
                'missing' => $missing,
                'can_finalize' => $scheme !== null,
                'final_score' => $grade?->final_score,
                'is_pass' => $grade?->is_pass,
                'released_at' => $grade?->released_at?->toIso8601String(),
                'unlockable' => $unlockable,
            ];
        }

        return $rows;
    }
}
