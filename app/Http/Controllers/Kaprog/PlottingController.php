<?php

namespace App\Http\Controllers\Kaprog;

use App\Actions\Supervision\AssignSupervisor;
use App\Actions\Supervision\ReplaceSupervisor;
use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Supervision\AssignSupervisorRequest;
use App\Http\Requests\Supervision\ReplaceSupervisorRequest;
use App\Http\Resources\Supervision\PlottingCandidateResource;
use App\Http\Resources\Supervision\WorkloadResource;
use App\Models\CompanyPeriod;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kaprog plotting (M5.2): the queue of `sedang_pkl` students without a
 * supervisor and the per-teacher workload. Assign and replace both delegate to
 * an Action that owns the lock and the 10-student ceiling.
 */
class PlottingController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $scope = new VisibleTo($user, Role::Kaprog);
        $majorIds = $scope->majorIds();

        $candidates = $scope->applications()
            ->where('status', ApplicationStatus::SedangPkl->value)
            ->whereDoesntHave('supervisorAssignments', fn ($query) => $query->whereNull('ended_at'))
            ->with(['student.user', 'classroom', 'major', 'companyPeriod.company'])
            ->orderBy('company_period_id')
            ->orderBy('id')
            ->get();

        $periodIds = $scope->applications()
            ->where('status', ApplicationStatus::SedangPkl->value)
            ->select('company_period_id');

        $periods = CompanyPeriod::query()
            ->whereIn('id', $periodIds)
            ->with('company')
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
            ->values();

        return Inertia::render('kaprog/plotting/index', [
            'tab' => (string) $request->query('tab', 'perlu-plotting'),
            'candidates' => PlottingCandidateResource::collection($candidates)->resolve($request),
            'workload' => WorkloadResource::collection($periods)->resolve($request),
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
