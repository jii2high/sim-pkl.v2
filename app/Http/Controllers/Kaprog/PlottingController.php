<?php

namespace App\Http\Controllers\Kaprog;

use App\Actions\Supervision\AssignSupervisor;
use App\Actions\Supervision\ReplaceSupervisor;
use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Supervision\AssignSupervisorRequest;
use App\Http\Requests\Supervision\ReplaceSupervisorRequest;
use App\Models\Application;
use App\Models\SupervisorAssignment;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kaprog plotting (M5.2): one page with a company table (students of the
 * Kaprog's major) and the per-teacher load. The 10-student ceiling per teacher
 * was removed; the company quota (default 6) governs how many students sit at
 * one company, and a teacher may supervise several companies.
 */
class PlottingController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $scope = new VisibleTo($user, Role::Kaprog);
        $majorIds = $scope->majorIds();

        $applications = $scope->applications()
            ->where('status', ApplicationStatus::SedangPkl->value)
            ->with([
                'student.user',
                'classroom',
                'major',
                'companyPeriod.company',
                'supervisorAssignments' => fn ($query) => $query
                    ->whereNull('ended_at')
                    ->with('teacherUser:id,name'),
            ])
            ->orderBy('company_period_id')
            ->orderBy('id')
            ->get();

        $teachers = User::query()
            ->role(Role::GuruPembimbing->value)
            ->whereHas('staffAssignments', fn ($query) => $query
                ->whereIn('major_id', $majorIds)
                ->where('assignment_role', 'guru')
                ->whereNull('ended_at'))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $teacher): array => ['id' => $teacher->id, 'name' => $teacher->name])
            ->values()
            ->all();

        return Inertia::render('kaprog/plotting/index', [
            'companies' => $this->companyRows($applications),
            'teacher_loads' => $this->teacherLoads($applications),
            'teachers' => $teachers,
        ]);
    }

    public function assign(AssignSupervisorRequest $request, AssignSupervisor $assign): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $scope = new VisibleTo($user, Role::Kaprog);

        $ids = $request->filled('susulan_application_id')
            ? [$request->integer('susulan_application_id')]
            : array_map('intval', (array) $request->input('application_ids', []));

        $ids = array_values(array_unique($ids));

        abort_if($ids === [], 422, 'Pilih minimal satu pengajuan.');
        abort_unless(
            $scope->applications()->whereIn('id', $ids)->count() === count($ids),
            404,
        );

        $this->assertTeacherInScope($request->integer('teacher_user_id'), $scope->majorIds());

        $assign->handle(
            $request->integer('company_period_id'),
            $request->integer('teacher_user_id'),
            $ids,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Siswa diplot dan surat tugas diterbitkan.',
        ]);

        return back();
    }

    public function replace(ReplaceSupervisorRequest $request, ReplaceSupervisor $replace): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $scope = new VisibleTo($user, Role::Kaprog);
        $applicationId = $request->integer('application_id');

        abort_unless($scope->applications()->whereKey($applicationId)->exists(), 404);

        $this->assertTeacherInScope($request->integer('teacher_user_id'), $scope->majorIds());

        $replace->handle($applicationId, $request->integer('teacher_user_id'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Guru pembimbing diganti dan surat tugas diterbitkan ulang.',
        ]);

        return back();
    }

    /**
     * @param  Collection<int, Application>  $applications
     * @return array<int, array<string, mixed>>
     */
    private function companyRows(Collection $applications): array
    {
        return $applications
            ->groupBy('company_period_id')
            ->map(function (Collection $rows): array {
                /** @var Application $first */
                $first = $rows->first();
                $period = $first->companyPeriod;

                $unassigned = $rows->filter(
                    fn (Application $application): bool => $application->supervisorAssignments->isEmpty(),
                );

                $teachers = $rows
                    ->flatMap(fn (Application $application) => $application->supervisorAssignments)
                    ->groupBy('teacher_user_id')
                    ->map(function (Collection $assignments): array {
                        /** @var SupervisorAssignment $firstAssignment */
                        $firstAssignment = $assignments->first();

                        return [
                            'id' => (int) $firstAssignment->teacher_user_id,
                            'name' => (string) $firstAssignment->teacherUser?->name,
                            'count' => $assignments->unique('application_id')->count(),
                        ];
                    })
                    ->values()
                    ->all();

                $suggested = $rows
                    ->first(fn (Application $application): bool => $application->supervisorAssignments->isNotEmpty())
                    ?->supervisorAssignments
                    ->first()
                    ?->teacherUser;

                return [
                    'id' => (int) $period->id,
                    'company_period_id' => (int) $period->id,
                    'company' => [
                        'id' => (int) $period->company->id,
                        'name' => (string) $period->company->name,
                        'address' => $period->company->address,
                    ],
                    'student_count' => $rows->count(),
                    'assigned_count' => $rows->count() - $unassigned->count(),
                    'unassigned' => $unassigned
                        ->map(fn (Application $application): array => [
                            'id' => (int) $application->id,
                            'name' => (string) $application->student->user->name,
                            'nis' => (string) $application->student->nis,
                        ])
                        ->values()
                        ->all(),
                    'teachers' => $teachers,
                    'suggested_teacher' => $suggested === null ? null : [
                        'id' => (int) $suggested->id,
                        'name' => (string) $suggested->name,
                    ],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Application>  $applications
     * @return list<array<string, mixed>>
     */
    private function teacherLoads(Collection $applications): array
    {
        /** @var array<int, array<string, mixed>> $loads */
        $loads = [];

        foreach ($applications as $application) {
            foreach ($application->supervisorAssignments as $assignment) {
                $teacherId = (int) $assignment->teacher_user_id;

                $loads[$teacherId] ??= [
                    'teacher' => [
                        'id' => $teacherId,
                        'name' => (string) $assignment->teacherUser?->name,
                    ],
                    'student_count' => 0,
                    'companies' => [],
                ];

                $loads[$teacherId]['student_count']++;

                $company = $application->companyPeriod->company;
                $companyId = (int) $company->id;

                if (! isset($loads[$teacherId]['companies'][$companyId])) {
                    $loads[$teacherId]['companies'][$companyId] = [
                        'id' => $companyId,
                        'name' => (string) $company->name,
                        'count' => 0,
                    ];
                }

                $loads[$teacherId]['companies'][$companyId]['count']++;
            }
        }

        return array_values(array_map(function (array $load): array {
            $load['companies'] = array_values($load['companies']);

            return $load;
        }, $loads));
    }

    /**
     * @param  list<int>  $majorIds
     */
    private function assertTeacherInScope(int $teacherId, array $majorIds): void
    {
        $inScope = User::query()
            ->whereKey($teacherId)
            ->role(Role::GuruPembimbing->value)
            ->whereHas('staffAssignments', fn ($query) => $query
                ->whereIn('major_id', $majorIds)
                ->where('assignment_role', 'guru')
                ->whereNull('ended_at'))
            ->exists();

        abort_unless($inScope, 422, 'Guru pembimbing tidak berada pada jurusanmu.');
    }
}
