<?php

namespace App\Http\Controllers\External;

use App\Actions\External\ExternalSignerResolver;
use App\Actions\Report\ApproveExternalStep;
use App\Actions\Report\BulkApproveExternal;
use App\Actions\Report\RejectExternalStep;
use App\Enums\ApprovalStep;
use App\Enums\ExternalLinkKind;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\ExternalAccessLink;
use App\Models\ExternalPerson;
use App\Models\Report;
use App\Models\ReportApproval;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The external signer portal (BR-70, AC-52): one link shows every report
 * waiting for this person, with a preview of the current version and
 * single/bulk approve or reject.
 */
class SignerController extends Controller
{
    public function index(Request $request, ExternalSignerResolver $resolver): Response|RedirectResponse
    {
        $link = $this->link($request);

        if (! $link instanceof ExternalAccessLink || $link->purpose !== ExternalLinkKind::ReportSigning) {
            return redirect()->route('external.invalid');
        }

        $person = $link->externalPerson;
        $reports = $this->reportsFor($person, $resolver);

        if ($reports->isEmpty()) {
            return redirect()->route('external.finished');
        }

        return Inertia::render('portal/signer/index', [
            'person' => $person->full_name,
            'items' => $reports->map(fn (Report $report): array => [
                'id' => $report->id,
                'student' => $report->application->student->user->name,
                'company' => $report->application->companyPeriod->company->name,
                'step_no' => $report->current_step?->value,
                'version_no' => (int) $report->versions->max('version_no'),
                'latest_note' => $report->approvals
                    ->where('status', 'rejected')
                    ->sortByDesc(fn (ReportApproval $approval): int => $approval->step_no->value)
                    ->first()
                    ?->latest_note,
                'preview_url' => $this->previewUrl($report),
            ])->values()->all(),
        ]);
    }

    public function approve(Request $request, int $report, ApproveExternalStep $approve, ExternalSignerResolver $resolver): RedirectResponse
    {
        [$person, $model, $step] = $this->resolveTarget($request, $report, $resolver);

        $approve->handle($model, $step->value, $person);

        return $this->afterAction($person, $resolver);
    }

    public function reject(Request $request, int $report, RejectExternalStep $reject, ExternalSignerResolver $resolver): RedirectResponse
    {
        [$person, $model, $step] = $this->resolveTarget($request, $report, $resolver);

        $reject->handle($model, $step->value, $person, (string) $request->input('note', ''));

        return back();
    }

    public function bulk(Request $request, BulkApproveExternal $bulk, ExternalSignerResolver $resolver): RedirectResponse
    {
        $link = $this->link($request);

        if (! $link instanceof ExternalAccessLink || $link->purpose !== ExternalLinkKind::ReportSigning) {
            return redirect()->route('external.invalid');
        }

        $request->validate([
            'report_ids' => ['required', 'array', 'min:1'],
            'report_ids.*' => ['integer'],
        ]);

        /** @var list<int> $ids */
        $ids = array_map('intval', (array) $request->input('report_ids', []));

        $results = $bulk->handle($link->externalPerson, $ids);

        Inertia::flash('bulkResults', $results);

        return $this->afterAction($link->externalPerson, $resolver);
    }

    /**
     * @return array{0: ExternalPerson, 1: Report, 2: ApprovalStep}
     */
    private function resolveTarget(Request $request, int $reportId, ExternalSignerResolver $resolver): array
    {
        $link = $this->link($request);

        abort_unless($link instanceof ExternalAccessLink && $link->purpose === ExternalLinkKind::ReportSigning, 404);

        $person = $link->externalPerson;
        $model = Report::query()
            ->with('application.companyPeriod')
            ->findOrFail($reportId);

        $step = $model->current_step;

        if (! $step instanceof ApprovalStep
            || $resolver->forApplication($model->application, $step)?->id !== $person->id) {
            abort(404);
        }

        return [$person, $model, $step];
    }

    private function afterAction(ExternalPerson $person, ExternalSignerResolver $resolver): RedirectResponse
    {
        if ($this->reportsFor($person, $resolver)->isEmpty()) {
            return redirect()->route('external.finished');
        }

        return back();
    }

    /**
     * @return Collection<int, Report>
     */
    private function reportsFor(ExternalPerson $person, ExternalSignerResolver $resolver)
    {
        return Report::query()
            ->where('status', ReportStatus::DalamPengesahan->value)
            ->whereIn('current_step', [
                ApprovalStep::PembimbingIndustri->value,
                ApprovalStep::KepalaIndustri->value,
            ])
            ->with([
                'application.student.user',
                'application.companyPeriod.company',
                'versions.file',
                'approvals',
            ])
            ->orderBy('id')
            ->get()
            ->filter(function (Report $report) use ($person, $resolver): bool {
                $step = $report->current_step;

                if (! $step instanceof ApprovalStep) {
                    return false;
                }

                return $resolver->forApplication($report->application, $step)?->id === $person->id;
            })
            ->values();
    }

    private function previewUrl(Report $report): ?string
    {
        $version = $report->versions->sortByDesc('version_no')->first();

        if ($version === null) {
            return null;
        }

        return route('external.file', ['uuid' => $version->file?->uuid]);
    }

    private function link(Request $request): ?ExternalAccessLink
    {
        $link = $request->attributes->get('external_link');

        return $link instanceof ExternalAccessLink ? $link : null;
    }
}
