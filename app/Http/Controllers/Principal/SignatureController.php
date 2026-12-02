<?php

namespace App\Http\Controllers\Principal;

use App\Actions\Report\ApproveStep;
use App\Actions\Report\BulkApprove;
use App\Actions\Report\RejectStep;
use App\Enums\ApprovalStep;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Report\ApproveStepRequest;
use App\Http\Requests\Report\BulkApproveReportRequest;
use App\Http\Requests\Report\RejectStepRequest;
use App\Http\Resources\Report\ReportQueueItemResource;
use App\Models\Report;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kepala Sekolah TTD (step 5) and Riwayat (M6.2). The chain is school-wide, so
 * the report scope is every report; bulk signing follows the same BR-30 rules
 * as Kaprog.
 */
class SignatureController extends Controller
{
    public function index(Request $request): Response
    {
        $items = $this->baseQuery($request)
            ->where('status', ReportStatus::DalamPengesahan->value)
            ->where('current_step', ApprovalStep::KepalaSekolah->value)
            ->orderBy('id')
            ->get();

        return Inertia::render('kepala-sekolah/ttd/index', [
            'items' => ReportQueueItemResource::collection($items),
            'counts' => ['waiting' => $items->count()],
        ]);
    }

    public function riwayat(Request $request): Response
    {
        $items = $this->baseQuery($request)
            ->where('status', ReportStatus::Legit->value)
            ->orderByDesc('legit_at')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('kepala-sekolah/riwayat/index', [
            'items' => ReportQueueItemResource::collection($items),
        ]);
    }

    public function approve(ApproveStepRequest $request, int $report, ApproveStep $approve): RedirectResponse
    {
        $approve->handle(
            $this->findWaiting($request, $report),
            ApprovalStep::KepalaSekolah->value,
            (string) $request->string('current_password'),
        );

        return $this->flash('Laporan disahkan.');
    }

    public function reject(RejectStepRequest $request, int $report, RejectStep $reject): RedirectResponse
    {
        $reject->handle(
            $this->findWaiting($request, $report),
            ApprovalStep::KepalaSekolah->value,
            (string) $request->string('note'),
        );

        return $this->flash('Laporan ditolak dengan catatan.', 'warning');
    }

    public function bulk(BulkApproveReportRequest $request, BulkApprove $bulk): RedirectResponse
    {
        /** @var list<int> $ids */
        $ids = array_map('intval', (array) $request->input('report_ids', []));

        $results = $bulk->handle(
            $ids,
            ApprovalStep::KepalaSekolah->value,
            (string) $request->string('current_password'),
        );

        $succeeded = count(array_filter($results, fn (array $row): bool => $row['success']));

        Inertia::flash('bulkResults', $results);
        Inertia::flash('toast', [
            'type' => $succeeded === count($results) ? 'success' : 'warning',
            'message' => "{$succeeded} dari ".count($results).' laporan disahkan.',
        ]);

        return back();
    }

    private function findWaiting(Request $request, int $id): Report
    {
        return $this->baseQuery($request)
            ->whereKey($id)
            ->where('status', ReportStatus::DalamPengesahan->value)
            ->where('current_step', ApprovalStep::KepalaSekolah->value)
            ->firstOrFail();
    }

    /**
     * @return Builder<Report>
     */
    private function baseQuery(Request $request): Builder
    {
        /** @var User $user */
        $user = $request->user();

        return (new VisibleTo($user, Role::KepalaSekolah))->reports()->with([
            'application.student.user',
            'application.classroom',
            'application.major',
            'application.companyPeriod.company',
            'versions',
            'approvals',
        ]);
    }

    private function flash(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
