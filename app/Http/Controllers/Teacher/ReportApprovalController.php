<?php

namespace App\Http\Controllers\Teacher;

use App\Actions\Report\ApproveStep;
use App\Actions\Report\RejectStep;
use App\Enums\ApprovalStep;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Report\ApproveStepRequest;
use App\Http\Requests\Report\RejectStepRequest;
use App\Models\Report;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Step 1 (Guru Pembimbing) from the guidance detail (task 5.3 slot). The report
 * is resolved through `VisibleTo`, so a teacher only signs a supervised student.
 */
class ReportApprovalController extends Controller
{
    public function approve(ApproveStepRequest $request, int $report, ApproveStep $approve): RedirectResponse
    {
        $approve->handle(
            $this->findWaiting($request, $report),
            ApprovalStep::GuruPembimbing->value,
            (string) $request->string('current_password'),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Laporan final disetujui; menunggu Kaprog.',
        ]);

        return back();
    }

    public function reject(RejectStepRequest $request, int $report, RejectStep $reject): RedirectResponse
    {
        $reject->handle(
            $this->findWaiting($request, $report),
            ApprovalStep::GuruPembimbing->value,
            (string) $request->string('note'),
        );

        Inertia::flash('toast', [
            'type' => 'warning',
            'message' => 'Laporan final dikembalikan ke siswa.',
        ]);

        return back();
    }

    private function findWaiting(Request $request, int $id): Report
    {
        /** @var User $user */
        $user = $request->user();

        return (new VisibleTo($user, Role::GuruPembimbing))->reports()
            ->whereKey($id)
            ->where('status', ReportStatus::DalamPengesahan->value)
            ->where('current_step', ApprovalStep::GuruPembimbing->value)
            ->firstOrFail();
    }
}
