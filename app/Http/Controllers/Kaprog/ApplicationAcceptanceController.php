<?php

namespace App\Http\Controllers\Kaprog;

use App\Actions\Application\AcceptApplication;
use App\Actions\Application\MarkNoReply;
use App\Actions\Application\MarkWithdrawn;
use App\Actions\Application\RejectByCompany;
use App\Actions\Application\SetPklDates;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Application\AcceptApplicationRequest;
use App\Http\Requests\Application\RejectCompanyRequest;
use App\Http\Requests\Application\SetPklDatesRequest;
use App\Http\Requests\Application\WithdrawApplicationRequest;
use App\Models\Application;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Kaprog acceptance and closure (M5.1): accept with the soft quota, reject by
 * company, no reply, withdraw, and BR-18 dates. Every lookup goes through
 * `VisibleTo`, so another major's application answers 404 before the Policy.
 */
class ApplicationAcceptanceController extends Controller
{
    public function accept(
        AcceptApplicationRequest $request,
        int $application,
        AcceptApplication $accept,
    ): RedirectResponse {
        $model = $this->find($request, $application);

        Gate::authorize('accept', $model);

        $override = $request->filled('override_reason')
            ? (string) $request->input('override_reason')
            : null;

        $accept->handle(
            $model,
            $override,
            $request->filled('start_date') ? (string) $request->input('start_date') : null,
            $request->filled('end_date') ? (string) $request->input('end_date') : null,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengajuan diterima; siswa berstatus sedang PKL.',
        ]);

        return back();
    }

    public function rejectCompany(
        RejectCompanyRequest $request,
        int $application,
        RejectByCompany $reject,
    ): RedirectResponse {
        $model = $this->find($request, $application);

        Gate::authorize('rejectByCompany', $model);

        $reject->handle(
            $model,
            $request->filled('note') ? (string) $request->input('note') : null,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengajuan ditolak oleh perusahaan.',
        ]);

        return back();
    }

    public function markNoReply(
        Request $request,
        int $application,
        MarkNoReply $markNoReply,
    ): RedirectResponse {
        $model = $this->find($request, $application);

        Gate::authorize('markNoReply', $model);

        $markNoReply->handle($model);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengajuan ditandai tidak ada balasan.',
        ]);

        return back();
    }

    public function withdraw(
        WithdrawApplicationRequest $request,
        int $application,
        MarkWithdrawn $withdraw,
    ): RedirectResponse {
        $model = $this->find($request, $application);

        Gate::authorize('markWithdrawn', $model);

        $withdraw->handle($model, (string) $request->string('reason'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Siswa ditandai mundur; bimbingan diarsipkan.',
        ]);

        return back();
    }

    public function updateDates(
        SetPklDatesRequest $request,
        int $application,
        SetPklDates $setDates,
    ): RedirectResponse {
        $model = $this->find($request, $application);

        Gate::authorize('updateDates', $model);

        $setDates->handle(
            $model,
            (string) $request->input('start_date'),
            (string) $request->input('end_date'),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Tanggal PKL diperbarui.',
        ]);

        return back();
    }

    private function find(Request $request, int $application): Application
    {
        /** @var User $user */
        $user = $request->user();

        $model = (new VisibleTo($user, Role::Kaprog))->applications()
            ->with([
                'companyPeriod.company',
                'major',
                'classroom',
                'student.user',
                'companyReplyFile',
                'histories' => fn ($query) => $query->orderBy('id')->with('actorUser'),
            ])
            ->findOrFail($application);

        Gate::authorize('view', $model);

        return $model;
    }
}
