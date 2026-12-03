<?php

namespace App\Http\Controllers\Walas;

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\User;
use App\Services\Monitoring\ApplicationStages;
use App\Services\Scope\VisibleTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * M8.3 / AC-41: the Walas monitoring list. It is read-only, always scoped to
 * the homeroom's classrooms before the stage filter and the `q` search, and the
 * chip counts come from the same scoped query (AC-59).
 */
class MonitoringController extends Controller
{
    public function index(Request $request, ApplicationStages $stages): Response
    {
        abort_unless(Role::tryFrom((string) session('active_role')) === Role::WaliKelas, 403);

        /** @var User $user */
        $user = $request->user();
        $scope = new VisibleTo($user, Role::WaliKelas);

        $stage = $this->stage($request);
        $query = $scope->applications()->with([
            'student.user',
            'classroom',
            'major',
            'companyPeriod.company',
        ]);

        if ($stage !== null) {
            $this->applyStage($query, $stage);
        }

        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) >= 2) {
            $query->where(function (Builder $query) use ($q): void {
                $query->whereHas('student.user', fn (Builder $user): Builder => $user->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('student', fn (Builder $student): Builder => $student->where('nis', 'like', "%{$q}%"));
            });
        }

        $applications = $query->orderBy('id')->get();

        return Inertia::render('walas/monitoring/index', [
            'stage' => $stage,
            'q' => $q,
            'counts' => $stages->counts($scope->applications()),
            'students' => $applications->map(fn (Application $application): array => [
                'id' => $application->id,
                'student_id' => $application->student_id,
                'name' => $application->student->user->name,
                'nis' => $application->student->nis,
                'classroom' => $application->classroom->name,
                'major' => $application->major->name,
                'company' => $application->companyPeriod->company->name,
                'status' => $application->status->value,
            ])->values()->all(),
        ]);
    }

    private function stage(Request $request): ?string
    {
        $stage = (string) $request->query('stage', '');

        return array_key_exists($stage, ApplicationStages::definitions()) ? $stage : null;
    }

    /**
     * @param  Builder<Application>  $query
     */
    private function applyStage(Builder $query, string $stage): void
    {
        if ($stage === ApplicationStages::SELESAI) {
            $query->where('status', ApplicationStatus::SedangPkl->value)
                ->whereHas('finalGrades', fn (Builder $grades): Builder => $grades
                    ->where('is_current', true)
                    ->whereNotNull('released_at'));

            return;
        }

        if ($stage === ApplicationStages::SEDANG_PKL) {
            $query->where('status', ApplicationStatus::SedangPkl->value)
                ->whereDoesntHave('finalGrades', fn (Builder $grades): Builder => $grades
                    ->where('is_current', true)
                    ->whereNotNull('released_at'));

            return;
        }

        $query->whereIn('status', ApplicationStages::statusesFor($stage));
    }
}
