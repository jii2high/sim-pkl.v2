<?php

namespace App\Http\Controllers\Kaprog;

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
use App\Models\Report;
use App\Models\ReportApproval;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use App\Services\Support\StuckDetector;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kaprog Laporan (M6.2, M8.3): one table of every report in the Kaprog's
 * majors. Only a report waiting at step 2 exposes the action menu (Detail,
 * Revisi, Verifikasi); other rows show a dash.
 */
class ReportQueueController extends Controller
{
    public function index(Request $request, StuckDetector $detector): Response
    {
        $stuckIds = array_values(
            $detector->stuckReports()
                ->map(fn (array $row): int => $row['report']->id)
                ->all(),
        );

        $paginator = $this->baseQuery($request)
            ->with('versions.file')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $rows = $paginator->getCollection()
            ->map(fn (Report $report): array => $this->row($report, $stuckIds))
            ->values();

        return Inertia::render('kaprog/report/index', [
            'rows' => [
                'data' => $rows->all(),
                'links' => [
                    'first' => $paginator->url(1),
                    'last' => $paginator->url($paginator->lastPage()),
                    'prev' => $paginator->previousPageUrl(),
                    'next' => $paginator->nextPageUrl(),
                ],
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'from' => $paginator->firstItem(),
                    'last_page' => $paginator->lastPage(),
                    'links' => $paginator->linkCollection()->all(),
                    'per_page' => $paginator->perPage(),
                    'to' => $paginator->lastItem(),
                    'total' => $paginator->total(),
                ],
            ],
            'waitingCount' => $this->baseQuery($request)
                ->where('status', ReportStatus::DalamPengesahan->value)
                ->where('current_step', ApprovalStep::Kaprog->value)
                ->count(),
        ]);
    }

    /**
     * @param  list<int>  $stuckIds
     * @return array<string, mixed>
     */
    private function row(Report $report, array $stuckIds): array
    {
        $latest = $report->versions->sortByDesc('version_no')->first();
        $file = $latest?->file;
        $step = $report->current_step;

        return [
            'id' => $report->id,
            'student' => [
                'name' => $report->application->student->user->name,
                'nis' => $report->application->student->nis,
            ],
            'classroom' => $report->application->classroom->name,
            'major' => $report->application->major->name,
            'company' => $report->application->companyPeriod->company->name,
            'status' => $report->status->value,
            'current_step' => $step?->value,
            'step_role' => $step === null ? null : $this->stepLabel($step),
            'version_no' => $latest?->version_no,
            'latest_note' => $this->latestNote($report),
            'stuck' => in_array($report->id, $stuckIds, true),
            'file' => $file === null ? null : [
                'name' => $file->original_name,
                'extension' => $file->extension,
                'url' => route('files.show', ['file' => $file->uuid]),
                'preview_url' => route('files.show', ['file' => $file->uuid]),
            ],
            'can_review' => $report->status === ReportStatus::DalamPengesahan
                && $step === ApprovalStep::Kaprog,
        ];
    }

    private function latestNote(Report $report): ?string
    {
        return $report->approvals
            ->where('status', 'rejected')
            ->sortByDesc(fn (ReportApproval $approval): int => $approval->step_no->value)
            ->first()
            ?->latest_note;
    }

    private function stepLabel(ApprovalStep $step): string
    {
        return match ($step) {
            ApprovalStep::GuruPembimbing => 'Guru Pembimbing',
            ApprovalStep::Kaprog => 'Kaprog',
            ApprovalStep::PembimbingIndustri => 'Pembimbing Industri',
            ApprovalStep::KepalaIndustri => 'Kepala Industri',
            ApprovalStep::KepalaSekolah => 'Kepala Sekolah',
        };
    }

    public function approve(ApproveStepRequest $request, int $report, ApproveStep $approve): RedirectResponse
    {
        $approve->handle(
            $this->findWaiting($request, $report),
            ApprovalStep::Kaprog->value,
            (string) $request->string('current_password'),
        );

        return $this->flash('Laporan ditandatangani.');
    }

    public function reject(RejectStepRequest $request, int $report, RejectStep $reject): RedirectResponse
    {
        $reject->handle(
            $this->findWaiting($request, $report),
            ApprovalStep::Kaprog->value,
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
            ApprovalStep::Kaprog->value,
            (string) $request->string('current_password'),
        );

        $succeeded = count(array_filter($results, fn (array $row): bool => $row['success']));

        Inertia::flash('bulkResults', $results);
        Inertia::flash('toast', [
            'type' => $succeeded === count($results) ? 'success' : 'warning',
            'message' => "{$succeeded} dari ".count($results).' laporan ditandatangani.',
        ]);

        return back();
    }

    private function findWaiting(Request $request, int $id): Report
    {
        return $this->baseQuery($request)
            ->whereKey($id)
            ->where('status', ReportStatus::DalamPengesahan->value)
            ->where('current_step', ApprovalStep::Kaprog->value)
            ->firstOrFail();
    }

    /**
     * @return Builder<Report>
     */
    private function baseQuery(Request $request): Builder
    {
        /** @var User $user */
        $user = $request->user();

        return (new VisibleTo($user, Role::Kaprog))->reports()->with([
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
