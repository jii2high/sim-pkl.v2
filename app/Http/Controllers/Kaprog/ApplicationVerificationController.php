<?php

namespace App\Http\Controllers\Kaprog;

use App\Actions\Application\ApproveByKaprog;
use App\Actions\Application\RejectByKaprog;
use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Application\RejectByKaprogRequest;
use App\Http\Resources\Application\ApplicationAcceptanceResource;
use App\Http\Resources\Application\ApplicationDetailResource;
use App\Http\Resources\Application\VerificationCardResource;
use App\Models\Application;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kaprog verification: the queue of applications in their majors plus the
 * detail panel chosen with `?application=` (one URL, no second detail route).
 * Out-of-scope ids never reach the policy: `VisibleTo` narrows the lookup, so
 * another major's application answers 404.
 */
class ApplicationVerificationController extends Controller
{
    public function index(Request $request): Response
    {
        $scope = $this->scope($request);

        $applications = $scope->applications()
            ->with([
                'student.user',
                'classroom',
                'major',
                'companyPeriod.company',
                'histories' => fn ($query) => $query
                    ->whereIn('action', ['kaprog_rejected', 'walas_rejected'])
                    ->latest('id'),
            ])
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $selected = null;
        $selectedId = $request->integer('application');
        $tab = (string) $request->query('tab', 'verifikasi');

        if ($selectedId > 0 && $tab !== 'penerimaan') {
            $model = $this->find($request, $selectedId);
            $selected = (new ApplicationDetailResource($model))->resolve($request);
        }

        $acceptance = null;
        $acceptanceSelected = null;

        if ($tab === 'penerimaan') {
            $statuses = [
                ApplicationStatus::SuratPengantarTerbit->value,
                ApplicationStatus::MenungguBalasanPerusahaan->value,
                ApplicationStatus::SedangPkl->value,
            ];

            $acceptanceRows = $scope->applications()
                ->whereIn('status', $statuses)
                ->with([
                    'student.user',
                    'classroom',
                    'major',
                    'companyPeriod.company',
                    'companyReplyFile',
                ])
                ->orderBy('id')
                ->paginate(10)
                ->withQueryString();

            $acceptance = ApplicationAcceptanceResource::collection($acceptanceRows);

            if ($selectedId > 0) {
                $model = $this->find($request, $selectedId);
                $acceptanceSelected = (new ApplicationDetailResource($model))->resolve($request);
            }
        }

        return Inertia::render('kaprog/applications/index', [
            'applications' => VerificationCardResource::collection($applications),
            'selected' => $selected,
            'pendingCount' => $scope->applications()
                ->where('status', ApplicationStatus::MenungguVerifikasiKaprog->value)
                ->count(),
            'acceptance' => $acceptance,
            'acceptanceSelected' => $acceptanceSelected,
            'tab' => $tab,
        ]);
    }

    public function approve(
        Request $request,
        int $application,
        ApproveByKaprog $approve,
    ): RedirectResponse {
        $model = $this->find($request, $application);

        Gate::authorize('approveByKaprog', $model);

        $approve->handle($model);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengajuan disetujui dan diteruskan ke Wali Kelas.',
        ]);

        return back();
    }

    public function reject(
        RejectByKaprogRequest $request,
        int $application,
        RejectByKaprog $reject,
    ): RedirectResponse {
        $model = $this->find($request, $application);

        Gate::authorize('rejectByKaprog', $model);

        $reject->handle($model, (string) $request->string('note'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengajuan ditolak dengan catatan.',
        ]);

        return back();
    }

    private function find(Request $request, int $application): Application
    {
        $model = $this->scope($request)->applications()
            ->with([
                'companyPeriod.company',
                'major',
                'classroom',
                'student.user',
                'histories' => fn ($query) => $query->orderBy('id')->with('actorUser'),
                'introductionGroupMember.group.members',
            ])
            ->findOrFail($application);

        Gate::authorize('view', $model);

        return $model;
    }

    private function scope(Request $request): VisibleTo
    {
        /** @var User $user */
        $user = $request->user();

        return new VisibleTo($user, Role::Kaprog);
    }
}
