<?php

namespace App\Http\Controllers\Walas;

use App\Actions\Application\ApproveByWalas;
use App\Actions\Application\RejectByWalas;
use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Application\BulkApproveGateRequest;
use App\Http\Requests\Application\RejectByWalasRequest;
use App\Http\Resources\Application\VerificationCardResource;
use App\Models\Application;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Gate 2 (Walas): the applications of the active Walas' classrooms that wait
 * for their signature. Bulk approve runs one Action per item in its own
 * transaction, so one failure never discards the others (M3 decision).
 */
class GateController extends Controller
{
    public function index(Request $request): Response
    {
        $items = $this->scope($request)->applications()
            ->where('status', ApplicationStatus::MenungguTtdWalas->value)
            ->with([
                'student.user',
                'classroom',
                'major',
                'companyPeriod.company',
            ])
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->get();

        return Inertia::render('walas/gate/index', [
            'items' => VerificationCardResource::collection($items),
            'counts' => [
                'waiting' => $items->count(),
                'approved' => $this->scope($request)->applications()
                    ->where('status', ApplicationStatus::MenungguSuratPengantar->value)
                    ->count(),
            ],
        ]);
    }

    public function approve(
        Request $request,
        int $application,
        ApproveByWalas $approve,
    ): RedirectResponse {
        $model = $this->find($request, $application);

        Gate::authorize('approveByWalas', $model);

        $approve->handle($model);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengajuan ditandatangani dan menunggu surat pengantar.',
        ]);

        return back();
    }

    public function reject(
        RejectByWalasRequest $request,
        int $application,
        RejectByWalas $reject,
    ): RedirectResponse {
        $model = $this->find($request, $application);

        Gate::authorize('rejectByWalas', $model);

        $reject->handle($model, (string) $request->string('note'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengajuan ditolak dengan catatan.',
        ]);

        return back();
    }

    public function approveMany(
        BulkApproveGateRequest $request,
        ApproveByWalas $approve,
    ): RedirectResponse {
        /** @var list<int> $ids */
        $ids = array_map('intval', (array) $request->input('application_ids', []));

        $models = $this->scope($request)->applications()
            ->with(['student.user'])
            ->whereKey($ids)
            ->get()
            ->keyBy('id');

        $results = [];

        foreach ($ids as $id) {
            $model = $models->get($id);

            if (! $model instanceof Application) {
                $results[] = [
                    'label' => "Pengajuan #{$id}",
                    'success' => false,
                    'reason' => 'Pengajuan di luar cakupan kelasmu.',
                ];

                continue;
            }

            $label = $model->student->user->name;

            try {
                Gate::authorize('approveByWalas', $model);

                $approve->handle($model);

                $results[] = ['label' => $label, 'success' => true];
            } catch (HttpException $exception) {
                $results[] = [
                    'label' => $label,
                    'success' => false,
                    'reason' => $exception->getMessage(),
                ];
            }
        }

        $succeeded = count(array_filter($results, fn (array $row): bool => $row['success']));

        Inertia::flash('gateResults', $results);
        Inertia::flash('toast', [
            'type' => $succeeded === count($results) ? 'success' : 'warning',
            'message' => "{$succeeded} dari ".count($results).' pengajuan disetujui.',
        ]);

        return back();
    }

    private function find(Request $request, int $application): Application
    {
        $model = $this->scope($request)->applications()
            ->with(['companyPeriod.company', 'major', 'classroom', 'student.user'])
            ->findOrFail($application);

        Gate::authorize('view', $model);

        return $model;
    }

    private function scope(Request $request): VisibleTo
    {
        /** @var User $user */
        $user = $request->user();

        return new VisibleTo($user, Role::WaliKelas);
    }
}
