<?php

namespace App\Http\Controllers\Kaprog;

use App\Actions\Application\ApproveByKaprog;
use App\Actions\Application\RejectByKaprog;
use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Application\RejectByKaprogRequest;
use App\Http\Resources\Application\ApplicationDetailResource;
use App\Http\Resources\Application\KaprogApplicationRowResource;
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
                'companyReplyFile',
                'histories' => fn ($query) => $query
                    ->whereIn('action', ['kaprog_rejected', 'walas_rejected'])
                    ->latest('id'),
            ])
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $selected = null;
        $selectedId = $request->integer('application');

        if ($selectedId > 0) {
            $selected = (new ApplicationDetailResource($this->find($request, $selectedId)))->resolve($request);
        }

        return Inertia::render('kaprog/applications/index', [
            'applications' => KaprogApplicationRowResource::collection($applications),
            'selected' => $selected,
            'pendingCount' => $scope->applications()
                ->where('status', ApplicationStatus::MenungguVerifikasiKaprog->value)
                ->count(),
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
                'companyReplyFile',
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
